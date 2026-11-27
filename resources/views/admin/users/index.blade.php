@extends('layouts.app')

@section('title', 'Admin Management – CypherLabs Super Admin')

@section('content')
<style>
    .admin-mgmt-wrapper {
        background: #070913;
        min-height: calc(100vh - 120px);
        padding: 3rem 1rem;
        color: #f8fafc;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .mgmt-card {
        background: rgba(13, 18, 33, 0.95);
        border: 1px solid rgba(0, 212, 255, 0.2);
        border-radius: 18px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
    }
    .pill-enabled {
        background: rgba(34, 197, 94, 0.15);
        border: 1px solid rgba(34, 197, 94, 0.4);
        color: #86efac;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .pill-disabled {
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid rgba(239, 68, 68, 0.4);
        color: #fca5a5;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .form-control-dark {
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #ffffff;
        border-radius: 8px;
        padding: 0.5rem 0.85rem;
    }
    .form-control-dark:focus {
        background: rgba(15, 23, 42, 0.95);
        border-color: #00d4ff;
        color: #ffffff;
        box-shadow: 0 0 10px rgba(0, 212, 255, 0.25);
    }
</style>

<div class="admin-mgmt-wrapper">
    <div class="container" style="max-width: 1200px;">
        <!-- Top Navigation -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <a href="{{ route('dashboard') }}" class="text-info text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                </a>
                <h1 class="h3 fw-bold text-white mt-1 mb-0">Multi-Admin Management</h1>
                <p class="text-white-50 small mb-0">Manage roles, independent login controls, and blog creation permissions across all administrators.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.profile.index') }}" class="btn btn-outline-light btn-sm rounded-pill">
                    <i class="fas fa-id-badge me-1"></i> Author Profiles
                </a>
                <a href="{{ route('admin.users.create') }}" class="btn btn-info btn-sm rounded-pill fw-semibold">
                    <i class="fas fa-user-plus me-1"></i> Add New Admin
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4" style="background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.3) !important; color: #86efac;">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4" style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3) !important; color: #fca5a5;">
                <i class="fas fa-exclamation-triangle me-2"></i> {{ session('error') }}
            </div>
        @endif

        <!-- Filter & Search Toolbar -->
        <div class="mgmt-card p-3 mb-4">
            <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary border-opacity-25 text-white-50"><i class="fas fa-search"></i></span>
                        <input type="text" name="search" class="form-control form-control-dark" placeholder="Search by name, email, phone..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select form-control-dark" onchange="this.form.submit()">
                        <option value="">All Statuses & Permissions</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active Accounts</option>
                        <option value="deactivated" {{ request('status') === 'deactivated' ? 'selected' : '' }}>Deactivated Accounts</option>
                        <option value="login_disabled" {{ request('status') === 'login_disabled' ? 'selected' : '' }}>Login Disabled</option>
                        <option value="blog_disabled" {{ request('status') === 'blog_disabled' ? 'selected' : '' }}>Blog Creation Disabled</option>
                        <option value="super_admin" {{ request('status') === 'super_admin' ? 'selected' : '' }}>Super Admins Only</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-info btn-sm flex-grow-1 rounded-pill">Filter</button>
                    @if(request('search') || request('status'))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill text-white-50">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Admins Table -->
        <div class="mgmt-card p-4 mb-4">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-white-50 small text-uppercase" style="border-bottom: 1px solid rgba(255, 255, 255, 0.1);">
                            <th>Admin Details</th>
                            <th>Role</th>
                            <th class="text-center">Account Status</th>
                            <th class="text-center">Login Access</th>
                            <th class="text-center">Blog Creation</th>
                            <th>Last Login</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admins as $admin)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-primary bg-gradient d-flex align-items-center justify-content-center text-white fw-bold" style="width: 38px; height: 38px; font-size: 0.95rem;">
                                            {{ strtoupper(substr($admin->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="text-white fw-semibold d-flex align-items-center gap-2">
                                                {{ $admin->name }}
                                                @if($admin->id === $superAdmin->id)
                                                    <span class="badge bg-info bg-opacity-25 text-info" style="font-size: 0.65rem;">You</span>
                                                @endif
                                            </div>
                                            <div class="small text-white-50">{{ $admin->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($admin->isSuperAdmin())
                                        <span class="badge bg-purple" style="font-size: 0.72rem;"><i class="fas fa-crown me-1"></i> Super Admin</span>
                                    @else
                                        <span class="badge bg-secondary" style="font-size: 0.72rem;"><i class="fas fa-shield-alt me-1"></i> Admin</span>
                                    @endif
                                </td>
                                <!-- Account Active Toggle -->
                                <td class="text-center">
                                    <form action="{{ route('admin.users.toggle', ['id' => $admin->id]) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="permission" value="is_active">
                                        <button type="submit" class="btn p-0 border-0" title="Click to toggle account status">
                                            @if($admin->is_active)
                                                <span class="pill-enabled"><i class="fas fa-check-circle me-1"></i> Active</span>
                                            @else
                                                <span class="pill-disabled"><i class="fas fa-ban me-1"></i> Deactivated</span>
                                            @endif
                                        </button>
                                    </form>
                                </td>
                                <!-- Login Access Toggle -->
                                <td class="text-center">
                                    <form action="{{ route('admin.users.toggle', ['id' => $admin->id]) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="permission" value="can_login">
                                        <button type="submit" class="btn p-0 border-0" title="Click to toggle login access">
                                            @if($admin->can_login)
                                                <span class="pill-enabled"><i class="fas fa-sign-in-alt me-1"></i> Allowed</span>
                                            @else
                                                <span class="pill-disabled"><i class="fas fa-lock me-1"></i> Revoked</span>
                                            @endif
                                        </button>
                                    </form>
                                </td>
                                <!-- Blog Creation Toggle -->
                                <td class="text-center">
                                    <form action="{{ route('admin.users.toggle', ['id' => $admin->id]) }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="permission" value="can_create_blogs">
                                        <button type="submit" class="btn p-0 border-0" title="Click to toggle blog creation permission">
                                            @if($admin->canCreateBlogs())
                                                <span class="pill-enabled"><i class="fas fa-feather-alt me-1"></i> Allowed</span>
                                            @else
                                                <span class="pill-disabled"><i class="fas fa-times-circle me-1"></i> Blocked</span>
                                            @endif
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <div class="small text-white">
                                        {{ $admin->last_login_at ? $admin->last_login_at->diffForHumans() : 'Never logged in' }}
                                    </div>
                                    <div class="small text-white-50">Joined {{ $admin->created_at ? $admin->created_at->format('M d, Y') : 'N/A' }}</div>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.users.edit', ['id' => $admin->id]) }}" class="btn btn-outline-info btn-sm rounded-pill">
                                        <i class="fas fa-cog me-1"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-white-50">
                                    No administrator accounts match the selected criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($admins->hasPages())
                <div class="mt-4">
                    {{ $admins->links() }}
                </div>
            @endif
        </div>

        <!-- Recent Audit Log Activity -->
        <div class="mgmt-card p-4">
            <h2 class="h5 fw-bold text-white mb-3"><i class="fas fa-history text-info me-2"></i>Recent Permission Audit Trail</h2>
            <div class="table-responsive">
                <table class="table table-dark table-sm table-borderless align-middle mb-0" style="font-size: 0.85rem;">
                    <thead>
                        <tr class="text-white-50 border-bottom border-secondary border-opacity-25">
                            <th>Timestamp</th>
                            <th>Action</th>
                            <th>Actor</th>
                            <th>Target User</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentLogs as $log)
                            <tr>
                                <td class="text-white-50">{{ $log->created_at->format('M d, H:i:s') }}</td>
                                <td>
                                    <span class="badge bg-secondary text-info bg-opacity-25 font-monospace">{{ $log->action }}</span>
                                </td>
                                <td class="text-white">{{ $log->user->name ?? 'System' }}</td>
                                <td class="text-white">{{ $log->targetUser->name ?? 'N/A' }}</td>
                                <td class="text-white-50 font-monospace small">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-white-50 text-center py-3">No audit events recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
