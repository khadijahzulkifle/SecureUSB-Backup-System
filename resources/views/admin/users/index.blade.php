@extends('layouts.app')
@section('title', 'Manage Users')
@section('breadcrumb')Admin / <strong>Manage Users</strong>@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="mb-0">Manage Users</h2>
        <small class="text-muted">Staff account management (OWASP A01)</small>
    </div>
</div>

<div class="page-card mb-3">
    <form method="GET" class="row g-2">
        <div class="col-md-9">
            <input type="text" name="search" class="form-control" placeholder="Search by username or email…" value="{{ request('search') }}">
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Search</button>
        </div>
    </form>
</div>

<div class="page-card">
    @if($users->isEmpty())
        <p class="text-muted text-center py-4">No staff users found.</p>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th>Status</th>
                        <th>Failed Attempts</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr>
                        <td class="text-muted small">{{ $user->id }}</td>
                        <td><i class="bi bi-person me-1 text-muted"></i>{{ $user->username }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->created_at->format('d/m/Y') }}</td>
                        <td>
                            @if($user->isLocked())
                                <span class="badge bg-danger">Locked</span>
                            @else
                                <span class="badge bg-success">Active</span>
                            @endif
                        </td>
                        <td>
                            @if($user->failed_attempts >= 3)
                                <span class="text-danger fw-semibold">{{ $user->failed_attempts }}</span>
                            @else
                                {{ $user->failed_attempts }}
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.users.toggle-lock', $user) }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm {{ $user->isLocked() ? 'btn-outline-success' : 'btn-outline-warning' }}">
                                    @if($user->isLocked())
                                        <i class="bi bi-unlock me-1"></i>Unlock
                                    @else
                                        <i class="bi bi-lock me-1"></i>Lock
                                    @endif
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline"
                                  onsubmit="return confirm('Delete user {{ $user->username }}? This cannot be undone.')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $users->links() }}</div>
    @endif
</div>
@endsection
