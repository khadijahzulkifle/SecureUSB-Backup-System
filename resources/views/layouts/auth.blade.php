<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- ── SEO ──────────────────────────────────────────────────────────── --}}
    <title>@yield('title', 'Login') — Secure File Backup and Encryption System</title>
    <meta name="description"        content="@yield('meta_description', 'Sign in to the Secure File Backup and Encryption System — a platform for encrypted file backup, AES-256 encryption, and secure storage management.')">
    <meta name="robots"             content="noindex, nofollow">{{-- Login pages must not be indexed --}}
    <meta name="theme-color"        content="#1e3a8a">
    <meta name="application-name"   content="Secure File Backup and Encryption System">
    <link rel="canonical"           href="{{ url()->current() }}">

    {{-- Open Graph --}}
    <meta property="og:type"        content="website">
    <meta property="og:url"         content="{{ url()->current() }}">
    <meta property="og:title"       content="@yield('title', 'Login') — Secure File Backup and Encryption System">
    <meta property="og:description" content="@yield('meta_description', 'Sign in to manage your encrypted file backups securely.')">
    <meta property="og:image"       content="{{ asset('og-image.png') }}">
    <meta property="og:site_name"   content="Secure File Backup and Encryption System">

    {{-- Twitter Card --}}
    <meta name="twitter:card"       content="summary">
    <meta name="twitter:title"      content="@yield('title', 'Login') — Secure File Backup and Encryption System">
    <meta name="twitter:description" content="@yield('meta_description', 'Sign in to manage your encrypted file backups securely.')">
    <meta name="twitter:image"      content="{{ asset('og-image.png') }}">

    {{-- ── Favicon ─────────────────────────────────────────────────────── --}}
    <link rel="icon"                href="{{ asset('favicon.svg') }}"  type="image/svg+xml">
    <link rel="alternate icon"      href="{{ asset('favicon.ico') }}"  type="image/x-icon">
    <link rel="apple-touch-icon"    href="{{ asset('favicon.svg') }}">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .auth-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 12px 40px rgba(0,0,0,.25);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
        }
        .auth-header {
            background: #1e3a8a;
            color: #fff;
            padding: 2rem;
            text-align: center;
        }
        .auth-body { padding: 2rem; }
        .form-control:focus { border-color: #1e3a8a; box-shadow: 0 0 0 .2rem rgba(30,58,138,.2); }
        .btn-brand { background: #1e3a8a; border: none; color: #fff; }
        .btn-brand:hover { background: #1e40af; color: #fff; }
        .captcha-img { border-radius: 6px; border: 1px solid #dee2e6; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-header" id="authHeader" style="background:#1e3a8a;">
            <i class="bi bi-shield-lock-fill" style="font-size:2.5rem;"></i>
            <h4 class="mt-2 mb-0">Secure File Backup and Encryption System</h4>
            <small class="opacity-75">@yield('subtitle')</small>
            @yield('header_extra')
        </div>
        <div class="auth-body">
            @if(session('success'))
                <div class="alert alert-success py-2"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>
            @endif
            @yield('content')
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
