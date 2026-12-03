<?php

namespace App\Actions;

use App\Models\FilePermission;
use App\Models\VaultFile;
use Illuminate\Support\Facades\DB;

class SyncFilePermissions
{
    /**
     * Replace the file's grants. Each grant is ['user_id' => int] or ['role' => string] plus a level.
     *
     * @param  array<int, array{user_id?: int|null, role?: string|null, level: string}>  $grants
     */
    public function __invoke(VaultFile $file, array $grants): void
    {
        DB::transaction(function () use ($file, $grants) {
            $file->permissions()->delete();

            foreach ($grants as $grant) {
                $userId = $grant['user_id'] ?? null;
                $role = $grant['role'] ?? null;

                if ($userId !== null && (int) $userId === $file->owner_id) {
                    continue;
                }

                FilePermission::updateOrCreate(
                    ['vault_file_id' => $file->id, 'user_id' => $userId, 'role' => $role],
                    ['level' => $grant['level']],
                );
            }
        });
    }
}
