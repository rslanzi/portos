<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Resources;

use Illuminate\Http\Request;
use App\Domain\Tickets\Enums\ScanStatus;
use App\Domain\Tickets\Models\Attachment;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Attachment */
final class AttachmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'filename' => $this->filename,
            'mime' => $this->mime,
            'size' => $this->size,
            'downloadable' => $this->isDownloadable(),
            'removed' => $this->scan_status === ScanStatus::Infected,
        ];
    }
}
