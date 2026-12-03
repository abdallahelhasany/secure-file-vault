<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\ShareLink;
use App\Models\User;
use App\Models\VaultFile;
use Illuminate\Http\Request;

class AccessLogger
{
    public function record(
        Request $request,
        string $action,
        string $outcome,
        ?VaultFile $file = null,
        ?User $user = null,
        ?ShareLink $link = null,
        ?string $reason = null,
    ): AccessLog {
        return AccessLog::create([
            'vault_file_id' => $file?->id,
            'file_name' => $file?->original_name,
            'share_link_id' => $link?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'outcome' => $outcome,
            'reason' => $reason,
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
            'created_at' => now(),
        ]);
    }
}
