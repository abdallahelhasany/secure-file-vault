<?php

namespace App\Actions;

use App\Models\ShareLink;
use Illuminate\Support\Facades\DB;

class RevokeShareLink
{
    public function __invoke(ShareLink $link): ShareLink
    {
        DB::transaction(function () use ($link) {
            ShareLink::whereKey($link->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        });

        return $link->refresh();
    }
}
