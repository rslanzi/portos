<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Domain\Customers\Http\Middleware\ResolveRequester;
use App\Domain\Tickets\Http\Controllers\ShowTicketController;
use App\Domain\Tickets\Http\Controllers\ListTicketsController;
use App\Domain\Tickets\Http\Controllers\StoreTicketController;
use App\Domain\Tickets\Http\Controllers\StoreUploadController;
use App\Domain\Tickets\Http\Controllers\ListMessagesController;
use App\Domain\Tickets\Http\Controllers\ReopenTicketController;
use App\Domain\Tickets\Http\Controllers\StoreMessageController;
use App\Domain\Tickets\Http\Controllers\MarkTicketReadController;
use App\Domain\Tickets\Http\Controllers\ShowWidgetConfigController;
use App\Domain\Applications\Http\Middleware\ResolveInstallationScope;
use App\Domain\Tickets\Http\Controllers\DownloadAttachmentController;

Route::prefix('v1')
    ->name('v1.tickets.')
    ->middleware(['auth:sanctum', ResolveInstallationScope::class, 'throttle:support', 'abilities:tickets:read', ResolveRequester::class])
    ->group(function (): void {
        Route::get('widget/config', ShowWidgetConfigController::class)->name('widget.config');
        Route::get('tickets', ListTicketsController::class)->name('tickets.index');
        Route::get('tickets/{ticketId}', ShowTicketController::class)->name('tickets.show');
        Route::get('tickets/{ticketId}/messages', ListMessagesController::class)->name('messages.index');
        Route::get('attachments/{attachmentId}/download', DownloadAttachmentController::class)->name('attachments.download');
        Route::post('tickets/{ticketId}/read', MarkTicketReadController::class)->name('tickets.read');

        Route::middleware('abilities:tickets:write')->group(function (): void {
            Route::post('tickets', StoreTicketController::class)->name('tickets.store');
            Route::post('tickets/{ticketId}/messages', StoreMessageController::class)->name('messages.store');
            Route::post('tickets/{ticketId}/reopen', ReopenTicketController::class)->name('tickets.reopen');
            Route::post('uploads', StoreUploadController::class)->name('uploads.store');
        });
    });
