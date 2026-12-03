<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFolderRequest;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;

class FolderController extends Controller
{
    public function store(StoreFolderRequest $request): RedirectResponse
    {
        $folder = Folder::create([
            'owner_id' => $request->user()->id,
            'parent_id' => $request->parentFolder()?->id,
            'name' => $request->validated('name'),
        ]);

        return redirect()->route('dashboard', ['folder' => $folder->parent_id])->with('status', 'Folder created.');
    }

    public function destroy(Folder $folder): RedirectResponse
    {
        $this->authorize('delete', $folder);

        if ($folder->children()->exists() || $folder->files()->exists()) {
            return back()->withErrors(['folder' => 'Only an empty folder can be deleted.']);
        }

        $parent = $folder->parent_id;
        $folder->delete();

        return redirect()->route('dashboard', ['folder' => $parent])->with('status', 'Folder deleted.');
    }
}
