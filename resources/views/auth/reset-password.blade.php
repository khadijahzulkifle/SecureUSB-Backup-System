@extends('layouts.auth')
@section('title', 'Reset Password')
@section('subtitle', 'Set your new password')
@section('meta_description', 'Reset your password for the Secure File Backup and Encryption System.')

@section('content')

<form method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    {{-- Email --}}
    <div class="mb-3">
        <label class="form-label fw-semibold">Email Address</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $email) }}" required maxlength="100" autofocus>
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    {{-- New Password --}}
    <div class="mb-3">
        <label class="form-label fw-semibold">New Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" id="newPassword"
                   class="form-control @error('password') is-invalid @enderror"
                   required minlength="8" maxlength="255">
            <button class="btn btn-outline-secondary" type="button" id="toggleNewPwd" tabindex="-1">
                <i class="bi bi-eye" id="eyeNew"></i>
            </button>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <small class="text-muted">Min. 8 chars with uppercase, lowercase, number, and special character.</small>
    </div>

    {{-- Confirm Password --}}
    <div class="mb-4">
        <label class="form-label fw-semibold">Confirm New Password</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
            <input type="password" name="password_confirmation" id="confirmPassword"
                   class="form-control @error('password_confirmation') is-invalid @enderror"
                   required maxlength="255">
            <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPwd" tabindex="-1">
                <i class="bi bi-eye" id="eyeConfirm"></i>
            </button>
            @error('password_confirmation')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2">
        <i class="bi bi-shield-check me-1"></i>Reset Password
    </button>
</form>

<hr>
<p class="text-center mb-0 small">
    <a href="{{ route('login') }}">Back to Sign In</a>
</p>
@endsection

@push('scripts')
<script>
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type  = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type  = 'password';
        icon.className = 'bi bi-eye';
    }
}

document.getElementById('toggleNewPwd').addEventListener('click', () => togglePassword('newPassword', 'eyeNew'));
document.getElementById('toggleConfirmPwd').addEventListener('click', () => togglePassword('confirmPassword', 'eyeConfirm'));
</script>
@endpush
