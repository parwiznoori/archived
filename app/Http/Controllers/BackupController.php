<?php

namespace App\Http\Controllers;

use App\Services\ArchiveBackup;
use Illuminate\Http\Request;

class BackupController extends Controller
{
    public function index(Request $request, ArchiveBackup $backup)
    {
        $user = $request->user();

        return response()->view('backup.index', [
            'ready' => $backup->directory() !== null,
            'state' => $backup->state(),
            'parts' => $backup->parts(),
            'operator' => $backup->allowed($user, 'operators'),
            'direct' => ArchiveBackup::direct($user),
            'approver' => $backup->allowed($user, 'approvers'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, ArchiveBackup $backup)
    {
        $backup->request($request->user());

        return redirect()->route('laravel_backup_panel.index');
    }

    public function direct(Request $request, ArchiveBackup $backup, ?string $id = null)
    {
        set_time_limit(0);
        $stream = $backup->prepareDownload($request->user(), $id);

        return response()->streamDownload($stream, 'archive-data-000001.zip', [
            'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ], 'attachment')->setPrivate();
    }

    public function approve(Request $request, ArchiveBackup $backup, string $id)
    {
        $backup->decide($request->user(), $id, true);

        return redirect()->route('laravel_backup_panel.index');
    }

    public function reject(Request $request, ArchiveBackup $backup, string $id)
    {
        $backup->decide($request->user(), $id, false);

        return redirect()->route('laravel_backup_panel.index');
    }

    public function download(Request $request, ArchiveBackup $backup, string $file)
    {
        return response()->download($backup->download($request->user(), $file), $file, [
            'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
        ], 'attachment')->setPrivate();
    }
}
