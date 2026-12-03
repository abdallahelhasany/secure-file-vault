<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\User;
use App\Models\VaultFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Runs the policy for a signed-in user and records the outcome, allowed or denied.
 */
class FileAccess
{
    public function __construct(private readonly AccessLogger $logger) {}

    /** Throws a 403 after logging the denial when the policy refuses. */
    public function authorize(Request $request, User $user, string $ability, VaultFile $file): void
    {
        $allowed = Gate::forUser($user)->allows($ability, $file);

        $this->logger->record(
            $request,
            $ability === 'download' ? 'download' : 'view',
            $allowed ? AccessLog::ALLOWED : AccessLog::DENIED,
            $file,
            $user,
            null,
            $allowed ? null : 'policy',
        );

        abort_unless($allowed, 403);
    }
}
