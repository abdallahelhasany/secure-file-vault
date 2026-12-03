<?php

namespace App\Services;

use App\Actions\CreateShareLink;
use App\Models\ShareLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ShareLinkService
{
    public function resolve(string $token): ?ShareLink
    {
        return ShareLink::with('file')
            ->where('token_hash', CreateShareLink::hashToken($token))
            ->first();
    }

    public function passphraseMatches(ShareLink $link, string $passphrase): bool
    {
        return $link->passphrase_hash !== null && Hash::check($passphrase, $link->passphrase_hash);
    }

    /**
     * Takes one download from the link. A single conditional UPDATE does the check and the
     * increment together, so two concurrent requests can never both take the last slot.
     */
    public function claimDownload(ShareLink $link): bool
    {
        return DB::transaction(function () use ($link) {
            $claimed = ShareLink::whereKey($link->id)
                ->whereNull('revoked_at')
                ->where('expires_at', '>', now())
                ->where(function ($q) {
                    $q->whereNull('max_downloads')->orWhereColumn('download_count', '<', 'max_downloads');
                })
                ->update(['download_count' => DB::raw('download_count + 1')]);

            return $claimed === 1;
        });
    }
}
