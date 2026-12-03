<?php

namespace App\Http\Controllers;

use App\Actions\CreateShareLink;
use App\Actions\RevokeShareLink;
use App\Http\Requests\StoreShareLinkRequest;
use App\Models\ShareLink;
use App\Models\VaultFile;
use Illuminate\Http\RedirectResponse;

class ShareLinkController extends Controller
{
    public function store(StoreShareLinkRequest $request, VaultFile $file, CreateShareLink $create): RedirectResponse
    {
        $this->authorize('manage', $file);

        $data = $request->validated();
        $result = $create(
            $file,
            $request->user(),
            now()->addHours((int) $data['ttl_hours']),
            isset($data['max_downloads']) ? (int) $data['max_downloads'] : null,
            $data['passphrase'] ?? null,
            $data['label'] ?? null,
        );

        return redirect()->route('files.show', $file)->with('new_link', route('share.show', $result['token']));
    }

    public function destroy(VaultFile $file, ShareLink $link, RevokeShareLink $revoke): RedirectResponse
    {
        $this->authorize('manage', $file);
        abort_unless($link->vault_file_id === $file->id, 404);

        $revoke($link);

        return redirect()->route('files.show', $file)->with('status', 'Link revoked.');
    }
}
