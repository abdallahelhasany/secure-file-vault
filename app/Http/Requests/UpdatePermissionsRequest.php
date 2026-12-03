<?php

namespace App\Http\Requests;

use App\Models\FilePermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $level = ['nullable', Rule::in([...FilePermission::LEVELS, 'none'])];

        return [
            'users' => ['nullable', 'array'],
            'users.*' => $level,
            'roles' => ['nullable', 'array'],
            'roles.*' => $level,
        ];
    }

    /** @return array<int, array{user_id?: int, role?: string, level: string}> */
    public function grants(): array
    {
        $grants = [];
        foreach ((array) $this->input('users', []) as $userId => $level) {
            if (in_array($level, FilePermission::LEVELS, true) && \App\Models\User::whereKey($userId)->exists()) {
                $grants[] = ['user_id' => (int) $userId, 'level' => $level];
            }
        }
        foreach ((array) $this->input('roles', []) as $role => $level) {
            if (in_array($level, FilePermission::LEVELS, true) && in_array($role, config('vault.roles'), true)) {
                $grants[] = ['role' => $role, 'level' => $level];
            }
        }

        return $grants;
    }
}
