<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BackupLog;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalUsers    = User::where('role', 'staff')->count();
        $totalBackups  = BackupLog::count();
        $totalEncrypted = BackupLog::where('encryption_status', 'encrypted')->count();
        $recentActivity = ActivityLog::with('user')->latest()->limit(10)->get();

        return view('admin.dashboard', compact('totalUsers', 'totalBackups', 'totalEncrypted', 'recentActivity'));
    }
}
