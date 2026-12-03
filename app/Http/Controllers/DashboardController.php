<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Folder;
use App\Models\ShareLink;
use App\Models\VaultFile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $folder = $request->integer('folder') ? Folder::findOrFail($request->integer('folder')) : null;
        if ($folder) {
            $this->authorize('view', $folder);
        }

        $folders = Folder::where('owner_id', $user->id)
            ->where('parent_id', $folder?->id)
            ->orderBy('name')->get();

        $files = VaultFile::where('owner_id', $user->id)
            ->where('folder_id', $folder?->id)
            ->latest()->get();

        $shared = collect();
        if (! $folder) {
            $shared = VaultFile::with('owner')
                ->where('owner_id', '!=', $user->id)
                ->whereHas('permissions', fn ($q) => $q->where('user_id', $user->id)->orWhere('role', $user->role))
                ->latest()->get();
        }

        $ownFileIds = VaultFile::where('owner_id', $user->id)->pluck('id');

        return view('dashboard', [
            'folder' => $folder,
            'breadcrumb' => $folder ? $folder->breadcrumb() : [],
            'folders' => $folders,
            'files' => $files,
            'shared' => $shared,
            'stats' => [
                'files' => $ownFileIds->count(),
                'bytes' => (int) VaultFile::where('owner_id', $user->id)->sum('size'),
                'active_links' => ShareLink::whereIn('vault_file_id', $ownFileIds)->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
                'denied_week' => AccessLog::whereIn('vault_file_id', $ownFileIds)->where('outcome', AccessLog::DENIED)->where('created_at', '>=', now()->subDays(7))->count(),
            ],
        ]);
    }
}
