<?php

declare(strict_types=1);

namespace App\Domain\Tickets\Http\Requests;

use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Http\FormRequest;
use App\Domain\Tickets\Http\Concerns\ReadsRequester;

final class StoreUploadRequest extends FormRequest
{
    use ReadsRequester;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $maxKilobytes = config()->integer('support.attachments.max_kilobytes');

        // mimetypes inspects the content, extensions the name: both must be allowed.
        return ['file' => ['required', 'file', "max:{$maxKilobytes}", 'mimetypes:application/pdf,image/png,image/jpeg,text/plain', 'extensions:pdf,png,jpg,jpeg,txt']];
    }

    public function upload(): UploadedFile
    {
        $file = $this->file('file');
        abort_unless($file instanceof UploadedFile, 500);

        return $file;
    }
}
