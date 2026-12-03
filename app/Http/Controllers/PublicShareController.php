<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnlockShareRequest;
use App\Models\AccessLog;
use App\Models\ShareLink;
use App\Services\AccessLogger;
use App\Services\ShareLinkService;
use App\Services\VaultStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicShareController extends Controller
{
    private const MESSAGES = [
        'unknown_link' => 'This link does not exist.',
        ShareLink::REVOKED => 'This link has been revoked by the owner.',
        ShareLink::EXPIRED => 'This link has expired.',
        ShareLink::EXHAUSTED => 'This link has reached its download limit.',
    ];

    public function __construct(
        private readonly ShareLinkService $links,
        private readonly AccessLogger $logger,
        private readonly VaultStorage $storage,
    ) {}

    public function show(Request $request, string $token): View|Response
    {
        $link = $this->links->resolve($token);

        if (! $link || ! $link->isActive()) {
            return $this->unavailable($request, $link, $link?->status() ?? 'unknown_link', 'view');
        }

        $this->logger->record($request, 'view', AccessLog::ALLOWED, $link->file, null, $link);

        return view('share.show', [
            'link' => $link,
            'file' => $link->file,
            'token' => $token,
            'unlocked' => $this->isUnlocked($request, $link),
        ]);
    }

    public function unlock(UnlockShareRequest $request, string $token): RedirectResponse|Response
    {
        $link = $this->links->resolve($token);

        if (! $link || ! $link->isActive()) {
            return $this->unavailable($request, $link, $link?->status() ?? 'unknown_link', 'unlock');
        }

        $key = 'share-unlock:'.$link->id.'|'.$request->ip();
        $max = config('vault.links.passphrase_attempts');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $this->logger->record($request, 'unlock', AccessLog::DENIED, $link->file, null, $link, 'throttled');

            return response()->view('share.unavailable', [
                'message' => 'Too many wrong passphrases. Wait a few minutes and try again.',
            ], 429);
        }

        if (! $link->hasPassphrase() || ! $this->links->passphraseMatches($link, $request->input('passphrase'))) {
            RateLimiter::hit($key, config('vault.links.passphrase_decay_seconds'));
            $this->logger->record($request, 'unlock', AccessLog::DENIED, $link->file, null, $link, 'wrong_passphrase');

            return redirect()->route('share.show', $token)->withErrors(['passphrase' => 'That passphrase is not correct.']);
        }

        RateLimiter::clear($key);
        $request->session()->put('unlocked_links.'.$link->id, true);
        $this->logger->record($request, 'unlock', AccessLog::ALLOWED, $link->file, null, $link);

        return redirect()->route('share.show', $token);
    }

    public function download(Request $request, string $token): StreamedResponse|Response
    {
        $link = $this->links->resolve($token);

        if (! $link || ! $link->isActive()) {
            return $this->unavailable($request, $link, $link?->status() ?? 'unknown_link', 'download');
        }

        if ($link->hasPassphrase() && ! $this->isUnlocked($request, $link)) {
            $this->logger->record($request, 'download', AccessLog::DENIED, $link->file, null, $link, 'passphrase_required');

            return response()->view('share.unavailable', ['message' => 'Enter the passphrase before downloading.'], 403);
        }

        if (! $this->storage->exists($link->file->stored_path)) {
            $this->logger->record($request, 'download', AccessLog::DENIED, $link->file, null, $link, 'file_missing');

            return response()->view('share.unavailable', ['message' => 'The file is no longer available.'], 404);
        }

        if (! $this->links->claimDownload($link)) {
            $link->refresh();

            return $this->unavailable($request, $link, $link->status() === ShareLink::ACTIVE ? ShareLink::EXHAUSTED : $link->status(), 'download');
        }

        $this->logger->record($request, 'download', AccessLog::ALLOWED, $link->file, null, $link);

        return $this->storage->download($link->file->stored_path, $link->file->original_name, $link->file->mime_type);
    }

    private function isUnlocked(Request $request, ShareLink $link): bool
    {
        return ! $link->hasPassphrase() || (bool) $request->session()->get('unlocked_links.'.$link->id, false);
    }

    private function unavailable(Request $request, ?ShareLink $link, string $reason, string $action): Response
    {
        $this->logger->record($request, $action, AccessLog::DENIED, $link?->file, null, $link, $reason);

        return response()->view('share.unavailable', [
            'message' => self::MESSAGES[$reason] ?? 'This link is not available.',
        ], $reason === 'unknown_link' ? 404 : 410);
    }
}
