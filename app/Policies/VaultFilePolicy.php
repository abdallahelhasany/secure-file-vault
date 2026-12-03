<?php

namespace App\Policies;

use App\Models\FilePermission;
use App\Models\User;
use App\Models\VaultFile;

class VaultFilePolicy
{
    /** Read the file page and metadata. A download grant implies view. */
    public function view(User $user, VaultFile $file): bool
    {
        return $this->grantedLevel($user, $file) !== null;
    }

    public function download(User $user, VaultFile $file): bool
    {
        return $this->grantedLevel($user, $file) === FilePermission::DOWNLOAD;
    }

    /** Share links, permissions, activity log, move and delete. */
    public function manage(User $user, VaultFile $file): bool
    {
        return $this->isOwnerOrAdmin($user, $file);
    }

    public function delete(User $user, VaultFile $file): bool
    {
        return $this->isOwnerOrAdmin($user, $file);
    }

    private function isOwnerOrAdmin(User $user, VaultFile $file): bool
    {
        return $user->isAdmin() || $file->owner_id === $user->id;
    }

    /** Highest level granted to this user by ownership, a user grant or a role grant. */
    private function grantedLevel(User $user, VaultFile $file): ?string
    {
        if ($this->isOwnerOrAdmin($user, $file)) {
            return FilePermission::DOWNLOAD;
        }

        $levels = $file->permissions()
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('role', $user->role))
            ->pluck('level');

        if ($levels->contains(FilePermission::DOWNLOAD)) {
            return FilePermission::DOWNLOAD;
        }

        return $levels->contains(FilePermission::VIEW) ? FilePermission::VIEW : null;
    }
}
