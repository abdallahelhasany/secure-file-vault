<?php

namespace App\Http\Controllers;

use App\Actions\DeleteFile;
use App\Actions\UploadFile;
use App\Http\Requests\MoveFileRequest;
use App\Http\Requests\UploadFileRequest;
use App\Models\VaultFile;
use App\Models\User;
use App\Services\FileAccess;
use App\Services\VaultStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function __construct(private readonly FileAccess $access) {}

    public function store(UploadFileRequest $request, UploadFile $upload): RedirectResponse
    {
        $folder = $request->targetFolder();
        $file = $upload($request->user(), $request->file('file'), $folder);

        return redirect()->route('dashboard', ['folder' => $folder?->id])
            ->with('status', '"'.$file->original_name.'" uploaded.');
    }

    public function show(Request $request, VaultFile $file): View
    {
        $this->access->authorize($request, $request->user(), 'view', $file);

        $canManage = $request->user()->can('manage', $file);
        $data = [
            'file' => $file->load('owner', 'folder'),
            'canManage' => $canManage,
            'canDownload' => $request->user()->can('download', $file),
        ];

        if ($canManage) {
            $data += [
                'links' => $file->shareLinks()->latest()->get(),
                'userGrants' => $file->permissions()->whereNotNull('user_id')->pluck('level', 'user_id'),
                'roleGrants' => $file->permissions()->whereNotNull('role')->pluck('level', 'role'),
                'candidates' => User::where('id', '!=', $file->owner_id)->orderBy('name')->get(),
                'folders' => $file->owner->folders()->orderBy('name')->get(),
            ];
        }

        return view('files.show', $data);
    }

    public function download(Request $request, VaultFile $file, VaultStorage $storage): StreamedResponse
    {
        $this->access->authorize($request, $request->user(), 'download', $file);

        abort_unless($storage->exists($file->stored_path), 404);

        return $storage->download($file->stored_path, $file->original_name, $file->mime_type);
    }

    public function move(MoveFileRequest $request, VaultFile $file): RedirectResponse
    {
        $this->authorize('manage', $file);

        $file->update(['folder_id' => $request->targetFolder()?->id]);

        return redirect()->route('files.show', $file)->with('status', 'File moved.');
    }

    public function destroy(VaultFile $file, DeleteFile $delete): RedirectResponse
    {
        $this->authorize('delete', $file);
        $folder = $file->folder_id;
        $delete($file);

        return redirect()->route('dashboard', ['folder' => $folder])->with('status', 'File deleted.');
    }
}
