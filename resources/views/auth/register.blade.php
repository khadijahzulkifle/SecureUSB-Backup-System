@extends('layouts.auth')
@section('title', 'Register')
@section('subtitle', 'Create your account')

@section('content')
<form method="POST" action="{{ route('register.submit') }}" novalidate>
    @csrf

    <div class="mb-3">
        <label class="form-label fw-semibold">Username</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control @error('username') is-invalid @enderror"
                   value="{{ old('username') }}" required minlength="3" maxlength="50"
                   pattern="[a-zA-Z0-9_]+" autofocus>
            @error('username')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <small class="text-muted">Letters, numbers and underscores only.</small>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Email</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required maxlength="100">
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="regPassword"
                   class="form-control @error('password') is-invalid @enderror"
                   required minlength="8" maxlength="255">
            <button class="btn btn-outline-secondary" type="button" id="togglePwd" tabindex="-1">
                <i class="bi bi-eye" id="eyeIcon"></i>
            </button>
        </div>
        @error('password')
            <div class="text-danger small mt-1">{{ $message }}</div>
        @enderror
        <small class="text-muted">Min 8 chars, must include uppercase, lowercase, number &amp; special character.</small>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Confirm Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" name="password_confirmation"
                   class="form-control @error('password_confirmation') is-invalid @enderror"
                   required maxlength="255">
            @error('password_confirmation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    {{-- CAPTCHA --}}
    <div class="mb-3">
        <label class="form-label fw-semibold">CAPTCHA</label>
        <div class="d-flex align-items-center gap-2 mb-2">
            <img src="{{ $captchaImage }}" alt="CAPTCHA" id="captchaImg" class="captcha-img" height="40">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="refreshCaptcha" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
        </div>
        <input type="text" name="captcha" class="form-control @error('captcha') is-invalid @enderror"
               placeholder="Enter code above" required maxlength="10" autocomplete="off">
        @error('captcha')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2">
        <i class="bi bi-person-plus me-1"></i> Register
    </button>
</form>

<hr>
<p class="text-center mb-0 small">
    Already have an account? <a href="{{ route('login') }}">Login here</a>
</p>
@endsection

@push('scripts')
<script>
document.getElementById('togglePwd').addEventListener('click', function () {
    const p = document.getElementById('regPassword');
    const i = document.getElementById('eyeIcon');
    if (p.type === 'password') { p.type = 'text'; i.className = 'bi bi-eye-slash'; }
    else { p.type = 'password'; i.className = 'bi bi-eye'; }
});
document.getElementById('refreshCaptcha').addEventListener('click', function () {
    fetch('{{ route('captcha.refresh') }}')
        .then(r => r.json())
        .then(d => { document.getElementById('captchaImg').src = d.image; });
});
</script>
@endpush
