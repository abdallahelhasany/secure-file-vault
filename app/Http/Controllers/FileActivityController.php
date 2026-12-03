<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\VaultFile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FileActivityController extends Controller
{
    public function show(Request $request, VaultFile $file): View
    {
        $this->authorize('manage', $file);

        $outcome = in_array($request->query('outcome'), [AccessLog::ALLOWED, AccessLog::DENIED], true)
            ? $request->query('outcome') : null;

        $logs = $file->accessLogs()
            ->with('user', 'shareLink')
            ->when($outcome, fn ($q) => $q->where('outcome', $outcome))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('files.activity', [
            'file' => $file,
            'logs' => $logs,
            'outcome' => $outcome,
            'totals' => [
                'allowed' => $file->accessLogs()->where('outcome', AccessLog::ALLOWED)->count(),
                'denied' => $file->accessLogs()->where('outcome', AccessLog::DENIED)->count(),
                'downloads' => $file->accessLogs()->where('action', 'download')->where('outcome', AccessLog::ALLOWED)->count(),
            ],
        ]);
    }
}
