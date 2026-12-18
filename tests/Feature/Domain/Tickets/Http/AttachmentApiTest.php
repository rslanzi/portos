<?php

declare(strict_types=1);

use Tests\Support\SaasClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use App\Domain\Tickets\Enums\MessageVisibility;
use App\Domain\Tickets\Jobs\PurgeExpiredDataJob;
use App\Domain\Tickets\Actions\StoreUploadAction;
use App\Domain\Tickets\Actions\AttachUploadsAction;
use App\Domain\Tickets\Actions\PurgeExpiredDataAction;
use App\Domain\Tickets\Queries\DownloadableAttachment;

mutates(StoreUploadAction::class, AttachUploadsAction::class, PurgeExpiredDataAction::class, DownloadableAttachment::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->saas = SaasClient::create();
    $this->saas->identity('1');
    $this->saas->identity('2');

    $this->upload = fn (string $user = '1'): string => $this
        ->post('/api/v1/uploads', ['file' => UploadedFile::fake()->createWithContent('../../nota.txt', 'ciao')], $this->saas->headers($user))
        ->assertCreated()
        ->json('data.id');
    $this->open = fn (array $ids) => $this->postJson('/api/v1/tickets', $this->saas->ticketPayload(['upload_ids' => $ids]), $this->saas->headers());
});

it('stores an upload privately and serves it only to who sees the ticket', function (): void {
    $id = ($this->upload)();
    ($this->open)([$id])->assertCreated();
    $attachment = Attachment::query()->sole();

    expect($attachment->filename)->toBe('nota.txt')->and($attachment->storage_key)->not->toContain('nota');
    Storage::disk('local')->assertExists($attachment->storage_key);
    $this->get("/api/v1/attachments/{$id}/download", $this->saas->headers())
        ->assertOk()->assertDownload('nota.txt')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get("/api/v1/attachments/{$id}/download", $this->saas->headers('2'))->assertNotFound();
});

it('hides attachments of internal notes and infected files', function (string $case): void {
    $id = ($this->upload)();
    ($this->open)([$id]);
    $attachment = Attachment::query()->sole();
    $case === 'internal'
        ? $attachment->message->forceFill(['visibility' => MessageVisibility::Internal])->save()
        : $attachment->forceFill(['scan_status' => ScanStatus::Infected])->save();

    $this->get("/api/v1/attachments/{$id}/download", $this->saas->headers())->assertNotFound();
})->with(['internal', 'infected']);

it('holds unscanned files back when scanning is required', function (): void {
    config(['support.attachments.allow_unscanned' => false]);
    $id = ($this->upload)();
    ($this->open)([$id]);

    $this->get("/api/v1/attachments/{$id}/download", $this->saas->headers())->assertNotFound();
});

it('rejects disallowed and oversized files', function (UploadedFile $file): void {
    $this->post('/api/v1/uploads', ['file' => $file], [...$this->saas->headers(), 'Accept' => 'application/json'])
        ->assertJsonValidationErrorFor('file');
})->with([
    // A real file: the fake one reports the type from its name, not from its content.
    'html disguised as text' => fn (): UploadedFile => new UploadedFile(
        tap((string) tempnam(sys_get_temp_dir(), 'upload'), fn (string $path): int|false => file_put_contents($path, '<!DOCTYPE html><html><body></body></html>')),
        'a.txt',
        test: true,
    ),
    'too large' => fn (): UploadedFile => UploadedFile::fake()->create('a.pdf', 10241, 'application/pdf'),
]);

it('consumes only an own, unused, unexpired upload', function (Closure $spoil): void {
    $id = ($this->upload)();
    $id = $spoil->call($this, $id);

    ($this->open)([$id])->assertUnprocessable()->assertJsonPath('code', 'tickets.invalid_upload');
    expect(Attachment::query()->whereNotNull('message_id')->count())->toBeLessThanOrEqual(1);
})->with([
    'of another user' => [fn (string $id): string => ($this->upload)('2')],
    'already used' => [function (string $id): string {
        ($this->open)([$id])->assertCreated();

        return $id;
    }],
    'expired' => [function (string $id): string {
        $this->travel(2)->days();

        return $id;
    }],
]);

it('purges expired uploads and their files', function (): void {
    ($this->upload)();
    $used = ($this->upload)();
    ($this->open)([$used]);
    $orphan = Attachment::query()->whereNull('message_id')->sole()->storage_key;
    $this->travel(2)->days();

    PurgeExpiredDataJob::dispatchSync();

    Storage::disk('local')->assertMissing($orphan);
    $this->assertDatabaseCount('attachments', 1);
    $this->assertDatabaseCount('idempotency_keys', 0);
});
