@extends('layouts.app')
@section('title', 'Encryption Logs')
@section('breadcrumb')Admin / Logs / <strong>Encryption Logs</strong>@endsection

@section('content')
<div class="mb-4">
    <h2 class="mb-0">Encryption Logs</h2>
    <small class="text-muted">Files encrypted and decrypted using AES-256 + RSA-2048</small>
</div>

<div class="page-card">
    @if($logs->isEmpty())
        <p class="text-muted text-center py-4">No encryption records found.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>File Name</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>User</th>
                        <th>Destination</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                    <tr>
                        <td><i class="bi bi-file-earmark-lock me-1 text-muted"></i>{{ $log->file_name }}</td>
                        <td>{{ $log->backup_time->format('d/m/Y H:i') }}</td>
                        <td><span class="badge bg-primary">AES-256 + RSA-2048</span></td>
                        <td>
                            @if($log->encryption_status === 'encrypted')
                                <span class="badge bg-success">Encrypted</span>
                            @else
                                <span class="badge bg-primary">Decrypted</span>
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
