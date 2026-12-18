<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Actions;

use Illuminate\Support\Facades\DB;
use App\Domain\Tickets\Models\Ticket;
use Illuminate\Support\Facades\Event;
use App\Domain\Tickets\Enums\AuthorKind;
use App\Domain\Tickets\Events\TicketOpened;
use App\Domain\Tickets\DTO\CreateTicketData;
use App\Domain\Tickets\Models\TicketMessage;
use App\Domain\Tickets\Enums\TicketEventType;
use App\Domain\Tickets\Enums\TicketVisibility;
use App\Domain\Applications\Queries\ApplicationSettings;
use App\Domain\Applications\Queries\ApplicationCategories;
use App\Domain\Tickets\Exceptions\UnknownCategoryException;
use App\Domain\Tickets\Exceptions\SharingNotAllowedException;

final readonly class CreateTicketAction
{
    public function __construct(
        private ApplicationCategories $categories,
        private ApplicationSettings $settings,
        private AttachUploadsAction $attachUploads,
        private RecordTicketEventAction $record,
    ) {}

    public function execute(CreateTicketData $data): Ticket
    {
        $category = $this->categories->activeOf($data->scope->applicationId)->where('key', $data->categoryKey)->first()
            ?? throw UnknownCategoryException::make();

        $isShared = $data->visibility === TicketVisibility::Tenant;

        if ($isShared && (! $data->requester->hasTenant || ! $this->settings->allowsTenantSharing($data->scope->applicationId))) {
            throw SharingNotAllowedException::make();
        }

        return DB::transaction(function () use ($data, $category): Ticket {
            $ticket = new Ticket;
            $ticket->workspace_id = $data->scope->workspaceId;
            $ticket->application_id = $data->scope->applicationId;
            $ticket->installation_id = $data->scope->installationId;
            $ticket->customer_account_id = $data->requester->accountId;
            $ticket->requester_id = $data->requester->identityId;
            $ticket->category_id = $category->id;
            $ticket->department_id = $category->default_department_id;
            $ticket->reference = $this->nextReference($data->scope->workspaceId);
            $ticket->subject = $data->subject;
            $ticket->impact = $data->impact;
            $ticket->visibility = $data->visibility;
            $ticket->diagnostic_context = $data->context === [] ? null : $data->context;
            $ticket->last_activity_at = now();
            $ticket->save();

            $message = new TicketMessage;
            $message->ticket_id = $ticket->id;
            $message->author_kind = AuthorKind::Customer;
            $message->author_identity_id = $data->requester->identityId;
            $message->body = $data->message;
            $message->save();

            $this->attachUploads->execute($message, $data->requester->identityId, $data->uploadIds);
            $this->record->execute($ticket, TicketEventType::Created, AuthorKind::Customer, $data->requester->identityId);
            Event::dispatch(new TicketOpened($ticket->id));

            return $ticket;
        });
    }

    /** The upsert locks the workspace counter until commit, so concurrent requests get distinct numbers. */
    private function nextReference(string $workspaceId): string
    {
        DB::table('ticket_sequences')->upsert(
            [['workspace_id' => $workspaceId, 'last_number' => 1]],
            ['workspace_id'],
            ['last_number' => DB::raw('last_number + 1')],
        );

        $number = DB::table('ticket_sequences')->where('workspace_id', $workspaceId)->lockForUpdate()->value('last_number');

        return sprintf('SD-%06d', is_numeric($number) ? (int) $number : 0);
    }
}
