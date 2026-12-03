<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vault_file_id', 'created_by', 'label', 'token_hash', 'token_hint', 'passphrase_hash', 'expires_at', 'max_downloads', 'download_count', 'revoked_at'])]
#[Hidden(['token_hash', 'passphrase_hash'])]
class ShareLink extends Model
{
    public const ACTIVE = 'active';

    public const REVOKED = 'revoked';

    public const EXPIRED = 'expired';

    public const EXHAUSTED = 'exhausted';

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'max_downloads' => 'integer',
            'download_count' => 'integer',
        ];
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(VaultFile::class, 'vault_file_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): string
    {
        if ($this->revoked_at !== null) {
            return self::REVOKED;
        }
        if ($this->expires_at->isPast()) {
            return self::EXPIRED;
        }
        if ($this->max_downloads !== null && $this->download_count >= $this->max_downloads) {
            return self::EXHAUSTED;
        }

        return self::ACTIVE;
    }

    public function isActive(): bool
    {
        return $this->status() === self::ACTIVE;
    }

    public function hasPassphrase(): bool
    {
        return $this->passphrase_hash !== null;
    }
}
