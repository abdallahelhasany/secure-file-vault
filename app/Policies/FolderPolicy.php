<?php

namespace App\Policies;

use App\Models\Folder;
use App\Models\User;

class FolderPolicy
{
    public function view(User $user, Folder $folder): bool
    {
        return $user->isAdmin() || $folder->owner_id === $user->id;
    }

    public function delete(User $user, Folder $folder): bool
    {
        return $this->view($user, $folder);
    }
}
