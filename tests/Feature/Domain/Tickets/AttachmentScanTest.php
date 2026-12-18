<?php

declare(strict_types=1);

use Tests\Support\SaasClient;
use Illuminate\Http\UploadedFile;
use App\Domain\Audit\Enums\AuditAction;
use App\Domain\Audit\Models\AuditEntry;
use Illuminate\Support\Facades\Storage;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use Tests\Fakes\Tickets\FakeAttachmentScanner;
use App\Domain\Tickets\Actions\ScanAttachmentAction;
use App\Domain\Tickets\Jobs\ScanPendingAttachmentsJob;
use App\Domain\Tickets\Contracts\AttachmentScannerContract;

mutates(ScanAttachmentAction::class);

beforeEach(function (): void {
    Storage::fake('local');
    config(['support.attachments.allow_unscanned' => false]);
    $this->scanner = new FakeAttachmentScanner;
    app()->instance(AttachmentScannerContract::class, $this->scanner);
    $this->saas = SaasClient::create();
    $this->saas->identity('1');

    $this->upload = function (string $content): Attachment {
        $id = $this->post('/api/v1/uploads', ['file' => UploadedFile::fake()->createWithContent('a.txt', $content)], [...$this->saas->headers('1'), 'Accept' => 'application/json'])
            ->assertCreated()->json('data.id');

        return Attachment::query()->findOrFail($id);
    };
});

it('makes a clean file available', function (): void {
    expect(($this->upload)('testo innocuo')->isDownloadable())->toBeTrue();
});

it('removes an infected file and records it', function (): void {
    $attachment = ($this->upload)('testo EICAR');

    expect($attachment->scan_status)->toBe(ScanStatus::Infected)->and($attachment->isDownloadable())->toBeFalse();
    Storage::disk('local')->assertMissing($attachment->storage_key);
    expect(AuditEntry::query()->where('action', AuditAction::InfectedFileRemoved)->sole()->subject_id)->toBe($attachment->id);
});

it('keeps a file unavailable while the scanner is down and scans it later', function (): void {
    $this->scanner->available = false;
    $attachment = ($this->upload)('testo');
    expect($attachment->scan_status)->toBe(ScanStatus::Pending)->and($attachment->isDownloadable())->toBeFalse();

    $this->scanner->available = true;
    dispatch_sync(new ScanPendingAttachmentsJob);

    expect($attachment->refresh()->scan_status)->toBe(ScanStatus::Clean);
});
