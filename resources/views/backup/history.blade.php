@extends('layouts.app')
@section('title', 'Backup History')
@section('breadcrumb')File Operations / <strong>Backup History</strong>@endsection

@section('content')
@if(session('success'))
    <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Backup History</h4>
        <p class="text-muted small mb-0">All your backup and encryption records</p>
    </div>
    <a href="{{ route('backup.index') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-plus me-1"></i>New Backup
    </a>
</div>

{{-- Summary row --}}
@php
    $all       = $allLogs ?? collect();
    $encrypted = $all->where('encryption_status','encrypted')->count();
    $pending   = $all->where('encryption_status','pending')->count();
    $decrypted = $all->where('encryption_status','decrypted')->count();
@endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card total">
            <div class="stat-icon total"><i class="bi bi-database"></i></div>
            <div class="stat-value">{{ $logs->total() }}</div>
            <div class="stat-label">Total Files</div>
            <div class="stat-trend neutral"><i class="bi bi-database"></i> All Files</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card encrypted">
            <div class="stat-icon encrypted"><i class="bi bi-shield-check"></i></div>
            <div class="stat-value">{{ $encrypted }}</div>
            <div class="stat-label">Encrypted</div>
            <div class="stat-trend up"><i class="bi bi-check-circle"></i> Secured</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card pending">
            <div class="stat-icon pending"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-value">{{ $pending }}</div>
            <div class="stat-label">Pending</div>
            @if($pending > 0)
            <div class="stat-trend up"><i class="bi bi-exclamation-circle"></i> Action needed</div>
            @else
            <div class="stat-trend neutral"><i class="bi bi-check-circle"></i> All clear</div>
            @endif
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card decrypted">
            <div class="stat-icon decrypted"><i class="bi bi-unlock"></i></div>
            <div class="stat-value">{{ $decrypted }}</div>
            <div class="stat-label">Decrypted</div>
            <div class="stat-trend neutral"><i class="bi bi-arrow-down-circle"></i> Restored</div>
        </div>
    </div>
</div>

{{-- Pending encryption alert --}}
@if($pending > 0)
<div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
    <div class="small">
        <strong>{{ $pending }} file(s)</strong> are backed up but not yet encrypted.
        <a href="{{ route('encrypt.index') }}" class="fw-semibold ms-1">Encrypt them now →</a>
    </div>
</div>
@endif

<div class="page-card">
    @if($logs->isEmpty())
        <div class="text-center py-5">
            <i class="bi bi-folder-x text-muted" style="font-size:3rem;"></i>
            <h6 class="mt-3 text-muted">No backup records yet</h6>
            <p class="small text-muted mb-3">Your backup history will appear here after you backup files.</p>
            <a href="{{ route('backup.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-upload me-1"></i>Start First Backup
            </a>
        </div>
    @else
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h6 class="mb-0 fw-semibold"><i class="bi bi-journal-text me-2 text-muted"></i>All Backup Records</h6>
            <span class="badge bg-light text-dark border">{{ $logs->total() }} total</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:35%">File</th>
                        <th>Size</th>
                        <th>Destination</th>
                        <th>Backup Time</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        @php
                            $ext = strtolower(pathinfo($log->file_name, PATHINFO_EXTENSION));
                            $ic = match(true){
                                $ext==='pdf' => ['pdf','bi-file-earmark-pdf'],
                                in_array($ext,['doc','docx']) => ['doc','bi-file-earmark-word'],
                                in_array($ext,['xls','xlsx']) => ['xls','bi-file-earmark-excel'],
                                in_array($ext,['jpg','jpeg','png','gif']) => ['img','bi-file-earmark-image'],
                                $ext==='txt' => ['txt','bi-file-earmark-text'],
                                $ext==='enc' => ['enc','bi-file-earmark-lock'],
                                default => ['def','bi-file-earmark'],
                            };
                            $statusClass = $log->encryption_status === 'encrypted' ? 'badge-encrypted' : ($log->encryption_status === 'decrypted' ? 'badge-decrypted' : 'badge-pending');
                            $statusLabel = $log->encryption_status === 'encrypted' ? 'Encrypted' : ($log->encryption_status === 'decrypted' ? 'Decrypted' : 'Pending');
                        @endphp
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="file-icon {{ $ic[0] }}" style="width:36px;height:36px;font-size:.95rem;flex-shrink:0;">
                                        <i class="bi {{ $ic[1] }}"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate" style="max-width:220px;" title="{{ $log->file_name }}">{{ $log->file_name }}</div>
                                        <div class="text-muted" style="font-size:.7rem;">{{ $log->mime_type ?? 'Unknown' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="small text-muted">{{ $log->file_size ?? '—' }}</td>
                            <td class="small">{{ $log->destination }}</td>
                            <td class="small text-muted">{{ $log->backup_time->format('d M Y, H:i') }}</td>
                            <td>
                                <span class="status-pill {{ $statusClass }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    @if($log->encryption_status === 'pending')
                                        <a href="{{ route('encrypt.index') }}" class="btn btn-sm btn-warning text-dark" title="Encrypt">
                                            <i class="bi bi-shield-lock"></i>
                                        </a>
                                    @elseif($log->encryption_status === 'encrypted')
                                        <a href="{{ route('decrypt.index') }}?backup={{ $log->id }}" class="btn btn-sm btn-outline-primary" title="Decrypt">
                                            <i class="bi bi-unlock"></i>
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('backup.destroy', $log->id) }}"
                                          onsubmit="return confirm('Delete \'{{ addslashes($log->file_name) }}\'? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3 px-1">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection

