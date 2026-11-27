@extends('layouts.app')

@section('title', 'All Author Profiles – CypherLabs Super Admin')

@section('content')
<style>
    .profiles-index-wrapper {
        background: #070913;
        min-height: calc(100vh - 120px);
        padding: 3rem 1rem;
        color: #f8fafc;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .profile-table-card {
        background: rgba(13, 18, 33, 0.95);
        border: 1px solid rgba(0, 212, 255, 0.2);
        border-radius: 18px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        overflow: hidden;
    }
</style>

<div class="profiles-index-wrapper">
    <div class="container" style="max-width: 1000px;">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('dashboard') }}" class="text-info text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                </a>
                <h1 class="h3 fw-bold text-white mt-1 mb-0">Manage Author Profiles (Super Admin)</h1>
            </div>
            <a href="{{ route('admin.profile.edit') }}" class="btn btn-outline-info btn-sm rounded-pill">
                <i class="fas fa-user-edit me-1"></i> Edit My Profile
            </a>
        </div>

        <div class="profile-table-card p-4">
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-white-50 small text-uppercase">
                            <th>Author</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Profile State</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($admins as $admin)
                            @php
                                $profile = $admin->authorProfile;
                                $isComplete = $admin->hasCompleteProfile();
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-info bg-gradient d-flex align-items-center justify-content-center text-white fw-bold" style="width: 36px; height: 36px; font-size: 0.9rem;">
                                            {{ strtoupper(substr($admin->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="text-white fw-semibold">{{ $profile->full_name ?? $admin->name }}</div>
                                            <div class="small text-white-50">{{ $profile->title ?? 'Title not set' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-white-50 small">{{ $admin->email }}</td>
                                <td>
                                    @if($admin->isSuperAdmin())
                                        <span class="badge bg-purple" style="font-size: 0.7rem;">Super Admin</span>
                                    @else
                                        <span class="badge bg-secondary" style="font-size: 0.7rem;">Admin</span>
                                    @endif
                                </td>
                                <td>
                                    @if($admin->isActive())
                                        <span class="badge bg-success" style="font-size: 0.7rem;">Active</span>
                                    @else
                                        <span class="badge bg-danger" style="font-size: 0.7rem;">Disabled</span>
                                    @endif
                                </td>
                                <td>
                                    @if($isComplete)
                                        <span class="text-success small fw-semibold"><i class="fas fa-check-circle me-1"></i> Complete</span>
                                    @else
                                        <span class="text-warning small fw-semibold"><i class="fas fa-exclamation-circle me-1"></i> Incomplete</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.profile.show', ['id' => $admin->id]) }}" class="btn btn-sm btn-outline-info rounded-pill">
                                        <i class="fas fa-edit me-1"></i> Edit Profile
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
