<?php

namespace App\Actions;

use App\Models\VaultFile;
use App\Services\VaultStorage;
use Illuminate\Support\Facades\DB;

class DeleteFile
{
    public function __construct(private readonly VaultStorage $storage) {}

    public function __invoke(VaultFile $file): void
    {
        $path = $file->stored_path;
        DB::transaction(fn () => $file->delete());
        $this->storage->delete($path);
    }
}
