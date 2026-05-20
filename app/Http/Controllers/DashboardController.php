<?php

namespace App\Http\Controllers;

use App\Models\BackupLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user       = Auth::user();
        $totalFiles = BackupLog::where('user_id', $user->id)->count();
        $encrypted  = BackupLog::where('user_id', $user->id)->where('encryption_status', 'encrypted')->count();
        $decrypted  = BackupLog::where('user_id', $user->id)->where('encryption_status', 'decrypted')->count();
        $pending    = BackupLog::where('user_id', $user->id)->where('encryption_status', 'pending')->count();
        $recent     = BackupLog::where('user_id', $user->id)
                               ->latest('backup_time')
                               ->limit(6)
                               ->get();

        return view('dashboard.index', compact('user', 'totalFiles', 'encrypted', 'decrypted', 'pending', 'recent'));
    }
}
