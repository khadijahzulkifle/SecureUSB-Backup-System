<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BackupLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function backup(Request $request): View
    {
        $query = BackupLog::with('user')->latest('backup_time');

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('file_name', 'like', "%{$s}%")
                  ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('encryption_status', $request->input('status'));
        }

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.logs.backup', compact('logs'));
    }

    public function encryption(Request $request): View
    {
        $query = BackupLog::with('user', 'encryptionKey')
                          ->whereIn('encryption_status', ['encrypted', 'decrypted'])
                          ->latest('backup_time');

        $logs = $query->paginate(20)->withQueryString();

        return view('admin.logs.encryption', compact('logs'));
    }

    public function activity(Request $request): View
    {
        $query = ActivityLog::with('user')->latest();

        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', '%' . $request->input('action') . '%');
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('admin.logs.activity', compact('logs'));
    }
}
