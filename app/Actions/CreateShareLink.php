<?php

namespace App\Actions;

use App\Models\ShareLink;
use App\Models\User;
use App\Models\VaultFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateShareLink
{
    /**
     * Creates the link and returns it with the plain token. The token is shown once
     * and only its SHA-256 is stored, like the passphrase, which is stored as a bcrypt hash.
     *
     * @return array{link: ShareLink, token: string}
     */
    public function __invoke(
        VaultFile $file,
        User $creator,
        \DateTimeInterface $expiresAt,
        ?int $maxDownloads = null,
        ?string $passphrase = null,
        ?string $label = null,
    ): array {
        $token = Str::random(48);

        $link = DB::transaction(fn () => ShareLink::create([
            'vault_file_id' => $file->id,
            'created_by' => $creator->id,
            'label' => $label,
            'token_hash' => self::hashToken($token),
            'token_hint' => substr($token, 0, 6),
            'passphrase_hash' => $passphrase !== null && $passphrase !== '' ? Hash::make($passphrase) : null,
            'expires_at' => $expiresAt,
            'max_downloads' => $maxDownloads,
            'download_count' => 0,
        ]));

        return ['link' => $link, 'token' => $token];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
