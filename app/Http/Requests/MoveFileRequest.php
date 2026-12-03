<?php

namespace App\Http\Requests;

use App\Models\Folder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class MoveFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $folder = $this->targetFolder();

        return $folder === null || Gate::forUser($this->user())->allows('view', $folder);
    }

    public function rules(): array
    {
        return ['folder_id' => ['nullable', 'integer', 'exists:folders,id']];
    }

    public function targetFolder(): ?Folder
    {
        $id = $this->input('folder_id');

        return $id ? Folder::find($id) : null;
    }
}
