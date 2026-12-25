<?php

declare(strict_types=1);

namespace App\Http\Requests\SupportRequests;

use App\Models\Attachment;
use Illuminate\Foundation\Http\FormRequest;

class StoreAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) (Attachment::MAX_SIZE_BYTES / 1024); // 5120 KB
        $mimes = implode(',', ['jpeg', 'png', 'pdf']);

        return [
            'file' => [
                'required',
                'file',
                "max:{$maxKb}",
                "mimes:{$mimes}",
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.max' => 'Attachments may not exceed 5 MB.',
            'file.mimes' => 'Only JPEG, PNG, and PDF files are accepted.',
        ];
    }
}
