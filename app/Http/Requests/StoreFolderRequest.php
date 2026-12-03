<?php

namespace App\Http\Requests;

use App\Models\Folder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $parent = $this->parentFolder();

        return $parent === null || Gate::forUser($this->user())->allows('view', $parent);
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:120', 'not_regex:/[\/\\\\]/',
                Rule::unique('folders', 'name')
                    ->where('owner_id', $this->user()->id)
                    ->where(fn ($q) => $this->input('parent_id') ? $q->where('parent_id', $this->input('parent_id')) : $q->whereNull('parent_id')),
            ],
            'parent_id' => ['nullable', 'integer', 'exists:folders,id'],
        ];
    }

    public function parentFolder(): ?Folder
    {
        $id = $this->input('parent_id');

        return $id ? Folder::find($id) : null;
    }
}
