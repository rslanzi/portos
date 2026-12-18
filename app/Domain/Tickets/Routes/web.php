<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Domain\Tickets\Http\Controllers\DownloadOperatorAttachmentController;

Route::middleware('auth')->group(function (): void {
    Route::get('back-office/attachments/{attachment}/download', DownloadOperatorAttachmentController::class)->name('tickets.attachments.download');
});
