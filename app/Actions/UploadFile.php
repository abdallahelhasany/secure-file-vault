<?php

namespace App\Actions;

use App\Models\Folder;
use App\Models\User;
use App\Models\VaultFile;
use App\Services\VaultStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class UploadFile
{
    public function __construct(private readonly VaultStorage $storage) {}

    public function __invoke(User $owner, UploadedFile $upload, ?Folder $folder = null): VaultFile
    {
        $stored = $this->storage->put($upload);

        try {
            return DB::transaction(fn () => VaultFile::create([
                'owner_id' => $owner->id,
                'folder_id' => $folder?->id,
                'original_name' => $this->storage->safeName($upload->getClientOriginalName()),
                'stored_path' => $stored['path'],
                'mime_type' => $stored['mime'],
                'size' => $stored['size'],
                'sha256' => $stored['sha256'],
            ]));
        } catch (\Throwable $e) {
            $this->storage->delete($stored['path']);
            throw $e;
        }
    }
}
