<?php

namespace App\Http\Requests;

use App\Models\Folder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class UploadFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $folder = $this->targetFolder();

        return $folder === null || Gate::forUser($this->user())->allows('view', $folder);
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required', 'file', 'max:'.config('vault.max_upload_kb'),
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value instanceof UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (in_array($ext, config('vault.blocked_extensions'), true)) {
                            $fail('Files with the .'.$ext.' extension cannot be stored in the vault.');
                        }
                    }
                },
            ],
            'folder_id' => ['nullable', 'integer', 'exists:folders,id'],
        ];
    }

    public function targetFolder(): ?Folder
    {
        $id = $this->input('folder_id');

        return $id ? Folder::find($id) : null;
    }
}
