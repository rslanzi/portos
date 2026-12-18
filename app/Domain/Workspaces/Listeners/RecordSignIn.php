<?php

declare(strict_types=1);

namespace App\Domain\Workspaces\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use App\Domain\Workspaces\Actions\RecordSignInAction;

final class RecordSignIn
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            app(RecordSignInAction::class)->execute($event->user);
        }
    }
}
