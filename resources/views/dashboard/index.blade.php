@extends('layouts.app')
@section('title', 'Dashboard')
@section('breadcrumb')<strong>Dashboard</strong>@endsection

@section('content')

{{-- Welcome banner --}}
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Welcome, {{ auth()->user()->username }} 👋</h4>
        <p class="text-muted mb-0 small">Secure File Backup &amp; Encryption System</p>
    </div>
</div>

{{-- Stats row --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card total">
            <div class="stat-icon total"><i class="bi bi-files"></i></div>
            <div class="stat-value">{{ $totalFiles }}</div>
            <div class="stat-label">Total Backups</div>
            <div class="stat-trend neutral"><i class="bi bi-database"></i> All files</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card encrypted">
            <div class="stat-icon encrypted"><i class="bi bi-shield-lock"></i></div>
            <div class="stat-value">{{ $encrypted }}</div>
            <div class="stat-label">Encrypted</div>
            <div class="stat-trend up"><i class="bi bi-check-circle"></i> Secured</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card pending">
            <div class="stat-icon pending"><i class="bi bi-hourglass-split"></i></div>
            <div class="stat-value">{{ $pending }}</div>
            <div class="stat-label">Pending Encrypt</div>
            @if($pending > 0)
            <div class="stat-trend up"><i class="bi bi-exclamation-circle"></i> Action needed</div>
            @else
            <div class="stat-trend neutral"><i class="bi bi-check-circle"></i> All clear</div>
            @endif
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card decrypted">
            <div class="stat-icon decrypted"><i class="bi bi-unlock"></i></div>
            <div class="stat-value">{{ $decrypted }}</div>
            <div class="stat-label">Decrypted</div>
            <div class="stat-trend neutral"><i class="bi bi-arrow-down-circle"></i> Restored</div>
        </div>
    </div>
</div>

{{-- 4 Action Buttons — matching wireframe --}}
<div class="page-card mb-4">
    <h6 class="text-muted fw-semibold mb-3 small text-uppercase">Quick Actions</h6>
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <a href="{{ route('backup.index') }}" class="action-btn w-100">
                <i class="bi bi-cloud-upload text-primary"></i>
                <span>Backup Files</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('encrypt.index') }}" class="action-btn w-100">
                <i class="bi bi-shield-lock" style="color:#d97706;"></i>
                <span>Encrypt Files</span>
                @if($pending > 0)
                    <span class="badge rounded-pill" style="background:#fde68a;color:#92400e;">{{ $pending }} pending</span>
                @endif
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('decrypt.index') }}" class="action-btn w-100">
                <i class="bi bi-unlock" style="color:#16a34a;"></i>
                <span>Decrypt Files</span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="{{ route('backup.history') }}" class="action-btn w-100">
                <i class="bi bi-clock-history" style="color:#7c3aed;"></i>
                <span>Backup History</span>
            </a>
        </div>
    </div>
</div>

{{-- Recent Activity --}}
<div class="page-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-muted"></i>Recent Activity</h6>
        <a href="{{ route('backup.history') }}" class="btn btn-sm btn-outline-primary">View All</a>
    </div>

    @if($recent->isEmpty())
        <div class="text-center py-4 text-muted">
            <i class="bi bi-inbox" style="font-size:2.5rem;opacity:.3;"></i>
            <p class="mt-2 mb-0 small">No backup activity yet. Start by clicking <strong>Backup Files</strong>.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>File</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Destination</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recent as $log)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                @php
                                    $ext = strtolower(pathinfo($log->file_name, PATHINFO_EXTENSION));
                                    $ico = match(true) {
                                        $ext === 'pdf'            => ['pdf','bi-file-earmark-pdf'],
                                        in_array($ext,['doc','docx']) => ['doc','bi-file-earmark-word'],
                                        in_array($ext,['xls','xlsx']) => ['xls','bi-file-earmark-excel'],
                                        in_array($ext,['jpg','jpeg','png','gif']) => ['img','bi-file-earmark-image'],
                                        $ext === 'txt'            => ['txt','bi-file-earmark-text'],
                                        $ext === 'enc'            => ['enc','bi-file-earmark-lock'],
                                        default                   => ['def','bi-file-earmark'],
                                    };
                                @endphp
                                <div class="file-icon {{ $ico[0] }} flex-shrink-0" style="width:30px;height:30px;font-size:1rem;">
                                    <i class="bi {{ $ico[1] }}"></i>
                                </div>
                                <span class="small fw-medium">{{ $log->file_name }}</span>
                            </div>
                        </td>
                        <td class="small text-muted">{{ $log->backup_time->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($log->encryption_status === 'encrypted')
                                <span class="badge badge-encrypted">Encrypted</span>
                            @elseif($log->encryption_status === 'decrypted')
                                <span class="badge badge-decrypted">Decrypted</span>
                            @else
                                <span class="badge badge-pending">Pending</span>
                            @endif
                        </td>
                        <td class="small">{{ $log->destination }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
