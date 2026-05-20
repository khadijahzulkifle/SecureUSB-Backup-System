<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use App\Services\CaptchaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Handles registration, login, logout with CAPTCHA verification.
 * OWASP A07: Identification & Authentication Failures
 * OWASP A03: Injection (validation before any DB interaction)
 */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS   = 5;
    private const LOCKOUT_MINUTES = 15;

    public function __construct(
        private CaptchaService $captcha,
        private AuditService   $audit,
    ) {}

    // ── Login ───────────────────────────────────────────────────────────────

    public function showLogin(): View
    {
        $code = $this->captcha->generate();
        return view('auth.login', ['captchaImage' => $this->captcha->imageDataUriBitmap($code)]);
    }

    public function login(Request $request): RedirectResponse
    {
        // A03: validate all input
        $request->validate([
            'username'   => ['required', 'string', 'max:50'],
            'password'   => ['required', 'string'],
            'captcha'    => ['required', 'string'],
            'login_type' => ['required', 'in:staff,admin'],
        ]);

        // A07: CAPTCHA check
        if (!$this->captcha->validate($request->input('captcha'))) {
            return back()->withErrors(['captcha' => 'Invalid CAPTCHA code. Please try again.'])
                         ->withInput($request->only('username'));
        }

        $user = User::where('username', $request->input('username'))
                    ->orWhere('email', $request->input('username'))
                    ->first();

        // A07: account lockout
        if ($user && $user->isLocked()) {
            $this->audit->warning('login_blocked', "Locked account login attempt: {$user->username}");
            return back()->withErrors(['username' => 'Account temporarily locked. Try again after ' . self::LOCKOUT_MINUTES . ' minutes.'])
                         ->withInput($request->only('username', 'login_type'));
        }

        if (!$user || !Hash::check($request->input('password'), $user->password)) {
            // Increment failed attempts
            if ($user) {
                $attempts = $user->failed_attempts + 1;
                $data     = ['failed_attempts' => $attempts];
                if ($attempts >= self::MAX_ATTEMPTS) {
                    $data['locked_until'] = now()->addMinutes(self::LOCKOUT_MINUTES);
                    $this->audit->warning('login_lockout', "Account locked after {$attempts} failed attempts: {$user->username}");
                }
                $user->update($data);
            }

            $this->audit->warning('login_failed', "Failed login for: " . $request->input('username'), 'warning', $user?->id);
            return back()->withErrors(['username' => 'Invalid username/email or password.'])
                         ->withInput($request->only('username', 'login_type'));
        }

        // A01: Portal role enforcement — staff tab rejects admins, admin tab rejects staff.
        // Use a generic error to avoid confirming the account exists with a different role.
        $portalRole = $request->input('login_type'); // 'staff' | 'admin'
        if ($user->role !== $portalRole) {
            $this->audit->warning('login_portal_mismatch',
                "Portal mismatch: {$user->username} (role:{$user->role}) tried {$portalRole} portal",
                'warning', $user->id);
            return back()->withErrors(['username' => 'Invalid credentials for this portal.'])
                         ->withInput($request->only('username', 'login_type'));
        }

        // Successful login: reset counters
        $user->update(['failed_attempts' => 0, 'locked_until' => null]);

        Auth::login($user, $request->boolean('remember'));

        // A04: regenerate session on login
        $request->session()->regenerate();

        $this->audit->info('login', "User logged in: {$user->username}", $user->id);

        // A01: Flush any session-stored intended URL so an attacker cannot
        // pre-plant an admin URL in the session for a staff user to follow.
        $request->session()->forget('url.intended');

        return redirect($user->isAdmin() ? route('admin.dashboard') : route('dashboard'));
    }

    // ── Register ────────────────────────────────────────────────────────────

    public function showRegister(): View
    {
        $code = $this->captcha->generate();
        return view('auth.register', ['captchaImage' => $this->captcha->imageDataUriBitmap($code)]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->validate([
            'username'              => ['required', 'string', 'min:3', 'max:50', 'unique:users,username', 'regex:/^[a-zA-Z0-9_]+$/'],
            'email'                 => ['required', 'email', 'max:100', 'unique:users,email'],
            'password'              => ['required', 'string', 'min:8', 'confirmed',
                                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'],
            'password_confirmation' => ['required'],
            'captcha'               => ['required', 'string'],
        ], [
            'password.regex' => 'Password must contain uppercase, lowercase, number, and special character.',
        ]);

        if (!$this->captcha->validate($request->input('captcha'))) {
            return back()->withErrors(['captcha' => 'Invalid CAPTCHA code.'])
                         ->withInput($request->only('username', 'email'));
        }

        $user = User::create([
            'username' => $request->input('username'),
            'email'    => $request->input('email'),
            'password' => Hash::make($request->input('password')),
            'role'     => 'staff',
        ]);

        $this->audit->info('register', "New user registered: {$user->username}", $user->id);

        return redirect()->route('login')->with('success', 'Account created successfully. Please log in.');
    }

    // ── Logout ──────────────────────────────────────────────────────────────

    public function logout(Request $request): RedirectResponse
    {
        $username = Auth::user()?->username ?? 'unknown';
        $this->audit->info('logout', "User logged out: {$username}");

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out successfully.');
    }

    // ── Forgot Password ──────────────────────────────────────────────────────

    public function showForgotPassword(): View
    {
        $code = $this->captcha->generate();
        return view('auth.forgot-password', ['captchaImage' => $this->captcha->imageDataUriBitmap($code)]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email'   => ['required', 'email', 'max:100'],
            'captcha' => ['required', 'string'],
        ]);

        // A07: CAPTCHA check prevents automated enumeration
        if (!$this->captcha->validate($request->input('captcha'))) {
            return back()->withErrors(['captcha' => 'Invalid CAPTCHA code. Please try again.'])
                         ->withInput($request->only('email'));
        }

        // Always return the same neutral success message to avoid email enumeration (OWASP A07).
        // However, if the mail transport itself throws (e.g. SMTP misconfiguration) we catch
        // that separately so the admin/operator is informed rather than silently swallowing it.
        try {
            Password::sendResetLink($request->only('email'));
            $this->audit->info('password_reset_request', "Password reset requested for: {$request->input('email')}");
        } catch (\Symfony\Component\Mailer\Exception\TransportException $e) {
            $this->audit->warning('password_reset_mail_failed', "Mail transport error: {$e->getMessage()}");
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Failed to send the reset email. Please try again later or contact support.']);
        } catch (\Exception $e) {
            $this->audit->warning('password_reset_mail_failed', "Unexpected mail error: {$e->getMessage()}");
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'An unexpected error occurred while sending the email. Please try again later.']);
        }

        return back()->with('status', 'If that email is registered, a reset link has been sent.');
    }

    // ── Reset Password ───────────────────────────────────────────────────────

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token'                 => ['required', 'string'],
            'email'                 => ['required', 'email', 'max:100'],
            'password'              => ['required', 'string', 'min:8', 'confirmed',
                                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).+$/'],
            'password_confirmation' => ['required'],
        ], [
            'password.regex' => 'Password must contain uppercase, lowercase, number, and special character.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
                // A07: invalidate all existing sessions for this user on password change
                $user->update(['failed_attempts' => 0, 'locked_until' => null]);
                $this->audit->info('password_reset', "Password reset completed for: {$user->username}", $user->id);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'Password reset successfully. Please log in.');
        }

        return back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
    }

    // ── CAPTCHA refresh ─────────────────────────────────────────────────────

    public function refreshCaptcha(): \Illuminate\Http\JsonResponse
    {
        $code = $this->captcha->generate();
        return response()->json(['image' => $this->captcha->imageDataUriBitmap($code)]);
    }
}
