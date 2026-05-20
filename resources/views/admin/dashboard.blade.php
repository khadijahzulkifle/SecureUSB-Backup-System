@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('breadcrumb')Admin / <strong>Dashboard</strong>@endsection

@section('content')
    <div class="mb-4">
        <h2 class="mb-0">Admin Dashboard</h2>
        <small class="text-muted">System monitoring and management</small>
    </div>

    {{-- Stats --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="page-card text-center">
                <i class="bi bi-people text-primary" style="font-size:2rem;"></i>
                <h3 class="mb-0 mt-2">{{ $totalUsers }}</h3>
                <small class="text-muted">Staff Users</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="page-card text-center">
                <i class="bi bi-cloud-upload text-info" style="font-size:2rem;"></i>
                <h3 class="mb-0 mt-2">{{ $totalBackups }}</h3>
                <small class="text-muted">Total Backups</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="page-card text-center">
                <i class="bi bi-shield-check text-success" style="font-size:2rem;"></i>
                <h3 class="mb-0 mt-2">{{ $totalEncrypted }}</h3>
                <small class="text-muted">Encrypted Files</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="page-card text-center">
                <i class="bi bi-activity text-warning" style="font-size:2rem;"></i>
                <h3 class="mb-0 mt-2">{{ $recentActivity->count() }}</h3>
                <small class="text-muted">Recent Events</small>
            </div>
        </div>
    </div>

    {{-- Quick Navigation --}}
    <div class="page-card mb-4">
        <h5 class="mb-3">Quick Navigation</h5>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.logs.backup') }}" class="btn btn-outline-primary">
                <i class="bi bi-journal-text me-1"></i> View Backup Logs
            </a>
            <a href="{{ route('admin.logs.encryption') }}" class="btn btn-outline-success">
                <i class="bi bi-shield-check me-1"></i> View Encryption Logs
            </a>
            <a href="{{ route('admin.logs.activity') }}" class="btn btn-outline-warning">
                <i class="bi bi-activity me-1"></i> Monitor System Activity
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-danger">
                <i class="bi bi-people me-1"></i> Manage Users
            </a>
        </div>
    </div>

    {{-- Recent Activity --}}
    <div class="page-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Recent System Activity</h5>
            <a href="{{ route('admin.logs.activity') }}" class="btn btn-sm btn-outline-primary">View All</a>
        </div>

        @if ($recentActivity->isEmpty())
            <p class="text-muted text-center py-3">No recent activity.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>Severity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentActivity as $log)
                            <tr>
                                <td class="small text-muted">{{ $log->created_at->format('d/m H:i') }}</td>
                                <td>{{ $log->user?->username ?? 'System' }}</td>
                                <td><code class="small">{{ $log->action }}</code></td>
                                <td>{{ Str::limit($log->description, 60) }}</td>
                                <td>
                                    @if ($log->severity === 'critical')
                                        <span class="badge bg-danger">Critical</span>
                                    @elseif($log->severity === 'warning')
                                        <span class="badge bg-warning text-dark">Warning</span>
                                    @else
                                        <span class="badge bg-secondary">Info</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
