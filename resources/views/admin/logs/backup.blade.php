@extends('layouts.app')
@section('title', 'Backup Logs')
@section('breadcrumb')Admin / Logs / <strong>Backup Logs</strong>@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">Backup Logs</h2>
        <small class="text-muted">All backup operations across users</small>
    </div>
</div>

<div class="page-card mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-6">
            <input type="text" name="search" class="form-control" placeholder="Search file name or user…" value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <option value="encrypted" @selected(request('status') === 'encrypted')>Encrypted</option>
                <option value="decrypted" @selected(request('status') === 'decrypted')>Decrypted</option>
                <option value="pending"   @selected(request('status') === 'pending')>Pending</option>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100">
                <i class="bi bi-search me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<div class="page-card">
    @if($logs->isEmpty())
        <p class="text-muted text-center py-4">No backup records found.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>File Name</th>
                        <th>Date</th>
                        <th>Encryption Status</th>
                        <th>User</th>
                        <th>Destination</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                    <tr>
                        <td><i class="bi bi-file-earmark-lock me-1 text-muted"></i>{{ $log->file_name }}</td>
                        <td>{{ $log->backup_time->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($log->encryption_status === 'encrypted')
                                <span class="badge bg-success">Encrypted</span>
                            @elseif($log->encryption_status === 'decrypted')
                                <span class="badge bg-primary">Decrypted</span>
                            @else
                                <span class="badge bg-warning text-dark">Pending</span>
                            @endif
                        </td>
                        <td>{{ $log->user?->username ?? '—' }}</td>
                        <td>{{ $log->destination }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
