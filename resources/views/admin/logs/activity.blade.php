@extends('layouts.app')
@section('title', 'System Activity')
@section('breadcrumb')Admin / Logs / <strong>System Activity</strong>@endsection

@section('content')
<div class="mb-4">
    <h2 class="mb-0">System Activity Monitor</h2>
    <small class="text-muted">Security and operational audit trail (OWASP A09)</small>
</div>

<div class="page-card mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-5">
            <input type="text" name="action" class="form-control" placeholder="Filter by action…" value="{{ request('action') }}">
        </div>
        <div class="col-md-4">
            <select name="severity" class="form-select">
                <option value="">All Severity</option>
                <option value="info"     @selected(request('severity') === 'info')>Info</option>
                <option value="warning"  @selected(request('severity') === 'warning')>Warning</option>
        
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Filter</button>
        </div>
    </form>
</div>

<div class="page-card">
    @if($logs->isEmpty())
        <p class="text-muted text-center py-4">No activity logs found.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th>IP</th>
                        <th>Severity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                    <tr @class(['table-warning' => $log->severity === 'warning', 'table-danger' => $log->severity === 'critical'])>
                        <td class="small">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $log->user?->username ?? '<em class="text-muted">System</em>' }}</td>
                        <td><code class="small">{{ $log->action }}</code></td>
                        <td>{{ Str::limit($log->description, 80) }}</td>
                        <td class="small text-muted">{{ $log->ip_address }}</td>
                        <td>
                            @if($log->severity === 'critical')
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
        <div class="mt-3">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
