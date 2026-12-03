<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShareLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:120'],
            'ttl_hours' => ['required', 'integer', 'min:1', 'max:'.config('vault.links.max_ttl_hours')],
            'max_downloads' => ['nullable', 'integer', 'min:1', 'max:'.config('vault.links.max_download_limit')],
            'passphrase' => ['nullable', 'string', 'min:6', 'max:100'],
        ];
    }
}
