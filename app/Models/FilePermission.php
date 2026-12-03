<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vault_file_id', 'user_id', 'role', 'level'])]
class FilePermission extends Model
{
    public const VIEW = 'view';

    public const DOWNLOAD = 'download';

    public const LEVELS = [self::VIEW, self::DOWNLOAD];

    public function file(): BelongsTo
    {
        return $this->belongsTo(VaultFile::class, 'vault_file_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
