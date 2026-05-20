@extends('layouts.auth')
@section('title', 'Login')
@section('subtitle', 'Sign in to your account')
@section('meta_description', 'Sign in to the Secure File Backup and Encryption System. Staff and admin portals available. Credentials are protected with CAPTCHA and account lockout.')

@section('header_extra')
{{-- Role toggle tabs --}}
<div class="d-flex mt-3 rounded-2 overflow-hidden" style="border:1px solid rgba(255,255,255,.25);">
    <button type="button" id="tabStaff"
            class="flex-fill py-2 border-0 fw-semibold role-tab active-tab"
            style="font-size:.82rem;background:rgba(255,255,255,.18);color:#fff;">
        <i class="bi bi-person-badge me-1"></i>Staff Login
    </button>
    <button type="button" id="tabAdmin"
            class="flex-fill py-2 border-0 fw-semibold role-tab"
            style="font-size:.82rem;background:transparent;color:rgba(255,255,255,.6);">
        <i class="bi bi-shield-lock me-1"></i>Admin Login
    </button>
</div>
@endsection

@section('content')
<form method="POST" action="{{ route('login.submit') }}" autocomplete="off" novalidate>
    @csrf
    <input type="hidden" name="login_type" id="loginType" value="staff">

    {{-- Role badge shown inside form --}}
    <div id="roleBadge" class="text-center mb-3">
        <span id="roleBadgeText" class="badge px-3 py-2" style="background:#dbeafe;color:#1e40af;font-size:.78rem;">
            <i class="bi bi-person-badge me-1"></i>Staff Portal
        </span>
    </div>

    {{-- Username/email --}}
    <div class="mb-3">
        <label class="form-label fw-semibold">Username or Email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control @error('username') is-invalid @enderror"
                   value="{{ old('username') }}" required autofocus maxlength="100">
            @error('username')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="loginPassword"
                   class="form-control @error('password') is-invalid @enderror" required maxlength="255">
            <button class="btn btn-outline-secondary" type="button" id="togglePwd" tabindex="-1">
                <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    {{-- CAPTCHA --}}
    <div class="mb-3">
        <label class="form-label fw-semibold">CAPTCHA</label>
        <div class="d-flex align-items-center gap-2 mb-2">
            <img src="{{ $captchaImage }}" alt="CAPTCHA" id="captchaImg" class="captcha-img" height="40">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="refreshCaptcha" title="Refresh CAPTCHA">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
        <input type="text" name="captcha" class="form-control @error('captcha') is-invalid @enderror"
               placeholder="Enter code above" required maxlength="10" autocomplete="off">
        @error('captcha')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember">Remember me</label>
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2" id="loginBtn">
        <i class="bi bi-box-arrow-in-right me-1"></i>
        <span id="loginBtnText">Sign In as Staff</span>
    </button>
</form>

<div class="text-center mt-2 small">
    <a href="{{ route('password.request') }}">Forgot your password?</a>
</div>

<hr>
<p class="text-center mb-0 small">
    Don't have an account? <a href="{{ route('register') }}">Register here</a>
</p>
@endsection

@push('scripts')
<script>
// ── Role tab toggle ─────────────────────────────────────────────────
const tabStaff  = document.getElementById('tabStaff');
const tabAdmin  = document.getElementById('tabAdmin');
const loginType = document.getElementById('loginType');
const badge     = document.getElementById('roleBadgeText');
const loginBtn  = document.getElementById('loginBtnText');

// Colours stored on the auth-header element
const header = document.getElementById('authHeader');

function setStaffMode() {
    loginType.value = 'staff';
    // Tab styles
    tabStaff.style.background = 'rgba(255,255,255,.18)';
    tabStaff.style.color      = '#fff';
    tabAdmin.style.background = 'transparent';
    tabAdmin.style.color      = 'rgba(255,255,255,.6)';
    // Header colour
    header.style.background   = '#1e3a8a';
    // Badge
    badge.style.background    = '#dbeafe';
    badge.style.color         = '#1e40af';
    badge.innerHTML            = '<i class="bi bi-person-badge me-1"></i>Staff Portal';
    loginBtn.textContent       = 'Sign In as Staff';
}

function setAdminMode() {
    loginType.value = 'admin';
    // Tab styles
    tabAdmin.style.background = 'rgba(255,255,255,.18)';
    tabAdmin.style.color      = '#fff';
    tabStaff.style.background = 'transparent';
    tabStaff.style.color      = 'rgba(255,255,255,.6)';
    // Header colour — darker charcoal for admin
    header.style.background   = '#0f172a';
    // Badge
    badge.style.background    = '#fde8ff';
    badge.style.color         = '#7e22ce';
    badge.innerHTML            = '<i class="bi bi-shield-lock me-1"></i>Admin Portal';
    loginBtn.textContent       = 'Sign In as Admin';
}

tabStaff.addEventListener('click', setStaffMode);
tabAdmin.addEventListener('click', setAdminMode);

// Restore the selected tab after a failed login (old() value preserved)
if ('{{ old('login_type', 'staff') }}' === 'admin') { setAdminMode(); }

// ── Password visibility ─────────────────────────────────────────────
document.getElementById('togglePwd').addEventListener('click', function () {
    const p = document.getElementById('loginPassword');
    const i = document.getElementById('eyeIcon');
    if (p.type === 'password') { p.type = 'text'; i.className = 'bi bi-eye-slash'; }
    else { p.type = 'password'; i.className = 'bi bi-eye'; }
});

// ── Refresh CAPTCHA ─────────────────────────────────────────────────
document.getElementById('refreshCaptcha').addEventListener('click', function () {
    fetch('{{ route('captcha.refresh') }}')
        .then(r => r.json())
        .then(d => { document.getElementById('captchaImg').src = d.image; });
});
</script>
@endpush
