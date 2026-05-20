@extends('layouts.auth')
@section('title', 'Forgot Password')
@section('subtitle', 'Reset your account password')
@section('meta_description', 'Request a password reset link for the Secure File Backup and Encryption System.')

@section('content')

@if (session('status'))
    <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
        <i class="bi bi-check-circle me-1"></i>{{ session('status') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if ($errors->has('email') && !$errors->has('captcha'))
    <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
        <i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first('email') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<p class="text-muted small mb-3">
    Enter your registered email address and we'll send you a password reset link.
</p>

<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf

    {{-- Email --}}
    <div class="mb-3">
        <label class="form-label fw-semibold">Email Address</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required maxlength="100" autofocus>
            @error('email')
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
        <input type="text" name="captcha"
               class="form-control @error('captcha') is-invalid @enderror"
               placeholder="Enter code above" required maxlength="10" autocomplete="off">
        @error('captcha')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2">
        <i class="bi bi-send me-1"></i>Send Reset Link
    </button>
</form>

<hr>
<p class="text-center mb-0 small">
    Remembered your password? <a href="{{ route('login') }}">Sign in</a>
</p>
@endsection

@push('scripts')
<script>
document.getElementById('refreshCaptcha').addEventListener('click', function () {
    fetch('{{ route('captcha.refresh') }}')
        .then(r => r.json())
        .then(d => { document.getElementById('captchaImg').src = d.image; });
});
</script>
@endpush
