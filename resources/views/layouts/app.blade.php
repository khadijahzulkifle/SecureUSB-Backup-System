<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color"      content="#1e3a8a">
    <meta name="robots"           content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') — Secure File Backup and Encryption System</title>

    {{-- Favicon --}}
    <link rel="icon"              href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon"    href="{{ asset('favicon.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon"  href="{{ asset('favicon.svg') }}">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-w: 260px;
            --topbar-h: 62px;
            --navy: #1e3a8a;
            --navy-dark: #172a6e;
            --navy-hover: rgba(255,255,255,.12);
            --surface: #f0f4f8;
        }

        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; font-family: 'Segoe UI', system-ui, sans-serif; background: var(--surface); color: #1e293b; }

        /* ── Sidebar ── */
        .sidebar {
            position: fixed; inset-block: 0; left: 0;
            width: var(--sidebar-w); background: var(--navy);
            display: flex; flex-direction: column; z-index: 1010;
            transition: transform .3s ease;
        }
        .sidebar-brand {
            display: flex; align-items: center; gap: .75rem;
            padding: 1.25rem 1.5rem; border-bottom: 1px solid rgba(255,255,255,.1);
        }
        .brand-icon {
            width: 36px; height: 36px; background: #fff; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            color: var(--navy); font-size: 1.2rem; flex-shrink: 0;
        }
        .brand-text { color: #fff; font-size: .75rem; line-height: 1.3; }
        .brand-text strong { display: block; font-size: .85rem; }

        /* Nav group labels */
        .nav-label {
            font-size: .65rem; font-weight: 700; letter-spacing: .1em;
            color: rgba(255,255,255,.4); text-transform: uppercase;
            padding: .5rem 1.5rem .3rem;
        }

        .sidebar-nav-wrap { flex: 1; overflow-y: auto; }
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav a {
            display: flex; align-items: center; gap: .75rem;
            padding: .75rem 1.5rem; color: rgba(255,255,255,.75); text-decoration: none;
            font-size: .875rem; transition: .15s; border-left: 3px solid transparent;
        }
        .sidebar-nav a:hover { background: var(--navy-hover); color: #fff; }
        .sidebar-nav a.active {
            background: var(--navy-hover); color: #fff;
            border-left-color: #60a5fa;
        }
        .sidebar-nav a i { width: 20px; text-align: center; font-size: 1rem; }

        .sidebar-footer {
            padding: .75rem 1rem; border-top: 1px solid rgba(255,255,255,.1);
        }
        .sidebar-footer form a {
            display: flex; align-items: center; gap: .75rem;
            padding: .65rem 1rem; color: rgba(255,255,255,.6); text-decoration: none;
            font-size: .875rem; border-radius: 6px; transition: .15s;
        }
        .sidebar-footer form a:hover { background: rgba(239,68,68,.2); color: #fca5a5; }

        /* ── Overlay ── */
        .sidebar-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1009;
        }
        /* ── Topbar ── */
        .topbar {
            position: fixed; top: 0; left: var(--sidebar-w); right: 0;
            height: var(--topbar-h); background: #fff; z-index: 1000;
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 2rem; box-shadow: 0 1px 0 #e2e8f0; transition: left .3s;
        }
        .topbar-left { display: flex; align-items: center; gap: 1rem; }
        .page-breadcrumb { font-size: .8rem; color: #64748b; }
        .page-breadcrumb strong { color: #1e293b; }
        .topbar-right { display: flex; align-items: center; gap: 1rem; }
        .user-chip {
            display: flex; align-items: center; gap: .5rem;
            background: #f1f5f9; border-radius: 20px;
            padding: .35rem .75rem .35rem .5rem; font-size: .85rem; color: #334155;
        }
        .user-chip i { font-size: 1.25rem; color: var(--navy); }

        /* ── Main content ── */
        .main-content {
            margin-left: var(--sidebar-w);
            padding: calc(var(--topbar-h) + 1.75rem) 2rem 2rem;
            min-height: 100vh; transition: margin-left .3s;
        }

        /* ── Cards ── */
        .card { border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .page-card { background: #fff; border-radius: 10px; padding: 1.5rem; margin-bottom: 1.5rem; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
        .stat-card {
            position: relative;
            background: #fff;
            border-radius: 14px;
            padding: 1.5rem;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,.08); }
        .stat-card::after {
            content: '';
            position: absolute;
            top: 0; right: 0;
            width: 100px; height: 100px;
            border-radius: 50%;
            opacity: .08;
            transform: translate(30%, -30%);
        }
        .stat-card.total::after { background: #3b82f6; }
        .stat-card.encrypted::after { background: #10b981; }
        .stat-card.pending::after { background: #f59e0b; }
        .stat-card.decrypted::after { background: #8b5cf6; }
        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 1rem;
        }
        .stat-icon.total { background: #eff6ff; color: #3b82f6; }
        .stat-icon.encrypted { background: #ecfdf5; color: #10b981; }
        .stat-icon.pending { background: #fffbeb; color: #f59e0b; }
        .stat-icon.decrypted { background: #f5f3ff; color: #8b5cf6; }
        .stat-value { font-size: 1.75rem; font-weight: 700; line-height: 1.2; color: #0f172a; }
        .stat-label { font-size: .8rem; font-weight: 500; color: #64748b; margin-top: .25rem; }
        .stat-trend {
            display: inline-flex; align-items: center; gap: .25rem;
            font-size: .7rem; font-weight: 600; margin-top: .5rem;
            padding: .2rem .5rem; border-radius: 6px;
        }
        .stat-trend.up { background: #ecfdf5; color: #059669; }
        .stat-trend.neutral { background: #f1f5f9; color: #64748b; }

        .backup-record-card {
            position: relative;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            padding: 1.5rem 1.4rem 1.4rem;
            box-shadow: 0 18px 40px rgba(15,23,42,.08);
            transition: transform .2s ease, box-shadow .2s ease;
            min-height: 260px;
            display: flex;
            flex-direction: column;
        }
        .backup-record-card::before {
            content: '';
            position: absolute;
            top: 1rem;
            left: 1.4rem;
            width: 60px;
            height: 4px;
            border-radius: 999px;
            background: linear-gradient(90deg, #2563eb, #0ea5e9);
            box-shadow: 0 8px 18px rgba(37,99,235,.18);
        }
        .backup-record-card:hover { transform: translateY(-2px); box-shadow: 0 22px 45px rgba(15,23,42,.14); }
        .status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .55rem .9rem;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .02em;
            text-transform: uppercase;
            box-shadow: 0 6px 15px rgba(15,23,42,.04);
        }
        .status-pill.badge-encrypted { background: #ecfdf5; color: #065f46; }
        .status-pill.badge-decrypted { background: #eff6ff; color: #1d4ed8; }
        .status-pill.badge-pending { background: #fff7ed; color: #c2410c; }
        .backup-record-meta {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            margin-top: .5rem;
        }
        .record-chip {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .55rem .9rem;
            border-radius: 999px;
            background: #f8fafc;
            color: #475569;
            border: 1px solid #e2e8f0;
            font-size: .78rem;
        }
        .backup-record-card .btn {
            min-width: 110px;
        }
        .backup-record-card .btn i { font-size: 1rem; }

        /* ── Action buttons (Dashboard) ── */
        .action-btn {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: .5rem; padding: 1.5rem 1rem; background: #fff; border: 2px solid #e2e8f0;
            border-radius: 12px; text-decoration: none; color: #334155;
            transition: all .2s; cursor: pointer; min-height: 110px;
        }
        .action-btn:hover { border-color: var(--navy); color: var(--navy); box-shadow: 0 4px 14px rgba(30,58,138,.12); transform: translateY(-2px); }
        .action-btn i { font-size: 1.75rem; }
        .action-btn span { font-size: .825rem; font-weight: 600; text-align: center; }

        /* ── Status badge pills ── */
        .badge-encrypted { background: #d1fae5; color: #065f46; }
        .badge-decrypted  { background: #dbeafe; color: #1e40af; }
        .badge-pending    { background: #fef3c7; color: #92400e; }

        /* ── File type icons ── */
        .file-icon { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; flex-shrink: 0; }
        .file-icon.pdf  { background: #fee2e2; color: #dc2626; }
        .file-icon.doc  { background: #dbeafe; color: #1d4ed8; }
        .file-icon.img  { background: #dcfce7; color: #16a34a; }
        .file-icon.xls  { background: #d1fae5; color: #047857; }
        .file-icon.txt  { background: #f3f4f6; color: #6b7280; }
        .file-icon.enc  { background: #fde68a; color: #d97706; }
        .file-icon.def  { background: #ede9fe; color: #7c3aed; }

        /* ── USB status indicator ── */
        .usb-status { display: inline-flex; align-items: center; gap: .5rem; padding: .4rem .85rem; border-radius: 20px; font-size: .8rem; font-weight: 600; }
        .usb-status.connected { background: #d1fae5; color: #065f46; }
        .usb-status.disconnected { background: #fee2e2; color: #991b1b; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; }
        .status-dot.pulse { animation: pulse 1.8s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.4} }
        .usb-status.connected .status-dot { background: #10b981; }

        /* ── Alerts ── */
        .toast-container { z-index: 9999; }

        /* ── Mobile menu button ── */
        .mobile-toggle { display: none; position: fixed; top: 1rem; left: 1rem; z-index: 1011; background: var(--navy); color: #fff; border: none; width: 42px; height: 42px; border-radius: 8px; font-size: 1.25rem; }

        @media (max-width: 768px) {
            .mobile-toggle { display: flex; align-items: center; justify-content: center; }
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-overlay.open { display: block; }
            .topbar { left: 0; }
            .main-content { margin-left: 0; padding: calc(var(--topbar-h) + 1rem) 1rem 1rem; }
        }
    </style>
    @stack('styles')
</head>
<body>

<button class="mobile-toggle" id="mobileToggle"><i class="bi bi-list"></i></button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="bi bi-shield-lock-fill"></i></div>
        <div class="brand-text">
            <strong>SecureFile</strong>
            Backup &amp; Encryption System
        </div>
    </div>

    <div class="sidebar-nav-wrap">
    @if(auth()->user()->isAdmin())
        {{-- Admin Navigation --}}
        <p class="nav-label">Admin Panel</p>
        <ul class="sidebar-nav">
            <li><a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>
                <i class="bi bi-speedometer2"></i> Dashboard
            </a></li>
            <li><a href="{{ route('admin.logs.backup') }}" @class(['active' => request()->routeIs('admin.logs.backup')])>
                <i class="bi bi-journal-text"></i> Backup Logs
            </a></li>
            <li><a href="{{ route('admin.logs.encryption') }}" @class(['active' => request()->routeIs('admin.logs.encryption')])>
                <i class="bi bi-shield-check"></i> Encryption Logs
            </a></li>
            <li><a href="{{ route('admin.logs.activity') }}" @class(['active' => request()->routeIs('admin.logs.activity')])>
                <i class="bi bi-activity"></i> System Activity
            </a></li>
            <li><a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users*')])>
                <i class="bi bi-people"></i> Manage Users
            </a></li>
        </ul>
    @else
        {{-- Staff Navigation — matches wireframe 4 actions --}}
        <p class="nav-label">Main Menu</p>
        <ul class="sidebar-nav">
            <li><a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>
                <i class="bi bi-house"></i> Dashboard
            </a></li>
        </ul>
        <p class="nav-label">File Operations</p>
        <ul class="sidebar-nav">
            <li><a href="{{ route('backup.index') }}" @class(['active' => request()->routeIs('backup.index')])>
                <i class="bi bi-cloud-upload"></i> Backup Files
            </a></li>
            <li><a href="{{ route('encrypt.index') }}" @class(['active' => request()->routeIs('encrypt*')])>
                <i class="bi bi-shield-lock"></i> Encrypt Files
            </a></li>
            <li><a href="{{ route('decrypt.index') }}" @class(['active' => request()->routeIs('decrypt*')])>
                <i class="bi bi-unlock"></i> Decrypt Files
            </a></li>
            <li><a href="{{ route('backup.history') }}" @class(['active' => request()->routeIs('backup.history')])>
                <i class="bi bi-clock-history"></i> Backup History
            </a></li>
        </ul>
    @endif
    </div>

    <div class="sidebar-footer">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <a href="#" onclick="this.closest('form').submit()">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </form>
    </div>
</aside>

<header class="topbar">
    <div class="topbar-left">
        <div class="page-breadcrumb">
            {!! $__env->yieldContent('breadcrumb', '<strong>Dashboard</strong>') !!}
        </div>
    </div>
    <div class="topbar-right">
        <div class="user-chip">
            <i class="bi bi-person-circle"></i>
            {{ auth()->user()->username }}
            @if(auth()->user()->isAdmin())
                <span class="badge ms-1" style="background:#fde68a;color:#92400e;font-size:.65rem;">Admin</span>
            @endif
        </div>
    </div>
</header>

<main class="main-content">

    {{-- Toast Notifications --}}
    @if(session('success') || session('error'))
    <div class="toast-container position-fixed top-0 end-0 p-3">
        @if(session('success'))
        <div class="toast align-items-center text-bg-success border-0 show" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
        @endif
        @if(session('error'))
        <div class="toast align-items-center text-bg-danger border-0 show" role="alert">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
        @endif
    </div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible d-flex gap-2 mb-4">
        <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
        <div>
            @foreach($errors->all() as $err)<div>{{ $err }}</div>@endforeach
        </div>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    @endif

    @yield('content')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    document.getElementById('mobileToggle').addEventListener('click', () => {
        sidebar.classList.toggle('open');
        overlay.classList.toggle('open');
    });
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
    });
    // Auto-dismiss toasts
    document.querySelectorAll('.toast').forEach(t => setTimeout(() => new bootstrap.Toast(t).hide(), 5000));
</script>
@stack('scripts')
</body>
</html>
