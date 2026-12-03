<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vault_file_id', 'file_name', 'share_link_id', 'user_id', 'action', 'outcome', 'reason', 'ip', 'user_agent', 'created_at'])]
class AccessLog extends Model
{
    public const UPDATED_AT = null;

    public const ALLOWED = 'allowed';

    public const DENIED = 'denied';

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(VaultFile::class, 'vault_file_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shareLink(): BelongsTo
    {
        return $this->belongsTo(ShareLink::class);
    }
}
