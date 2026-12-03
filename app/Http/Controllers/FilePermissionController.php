<?php

namespace App\Http\Controllers;

use App\Actions\SyncFilePermissions;
use App\Http\Requests\UpdatePermissionsRequest;
use App\Models\VaultFile;
use Illuminate\Http\RedirectResponse;

class FilePermissionController extends Controller
{
    public function update(UpdatePermissionsRequest $request, VaultFile $file, SyncFilePermissions $sync): RedirectResponse
    {
        $this->authorize('manage', $file);

        $sync($file, $request->grants());

        return redirect()->route('files.show', $file)->with('status', 'Permissions saved.');
    }
}
