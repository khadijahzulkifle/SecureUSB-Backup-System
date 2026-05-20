<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * OWASP A01: Broken Access Control — admins manage user accounts.
 */
class UserController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function index(Request $request): View
    {
        $query = User::where('role', 'staff')->latest();

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(fn ($q) => $q->where('username', 'like', "%{$s}%")
                                       ->orWhere('email', 'like', "%{$s}%"));
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function toggleLock(Request $request, User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot lock admin accounts.');
        }

        if ($user->isLocked()) {
            $user->update(['locked_until' => null, 'failed_attempts' => 0]);
            $msg = "Account unlocked: {$user->username}";
            $this->audit->warning('admin_unlock_user', $msg);
            return back()->with('success', "User {$user->username} has been unlocked.");
        }

        $user->update(['locked_until' => now()->addYears(10)]);
        $msg = "Account locked: {$user->username}";
        $this->audit->warning('admin_lock_user', $msg);
        return back()->with('success', "User {$user->username} has been locked.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            abort(403, 'Cannot delete admin accounts.');
        }

        $username = $user->username;
        $user->delete();

        $this->audit->warning('admin_delete_user', "Deleted user: {$username}", 'warning');
        return back()->with('success', "User {$username} deleted.");
    }
}
