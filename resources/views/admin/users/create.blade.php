@extends('layouts.app')

@section('title', 'Add New Administrator – CypherLabs')

@section('content')
<style>
    .admin-form-wrapper {
        background: #070913;
        min-height: calc(100vh - 120px);
        padding: 3rem 1rem;
        color: #f8fafc;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .form-card {
        background: rgba(13, 18, 33, 0.95);
        border: 1px solid rgba(0, 212, 255, 0.2);
        border-radius: 18px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
    }
    .form-control-dark {
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #ffffff;
        border-radius: 8px;
        padding: 0.75rem 1rem;
    }
    .form-control-dark:focus {
        background: rgba(15, 23, 42, 0.95);
        border-color: #00d4ff;
        color: #ffffff;
        box-shadow: 0 0 15px rgba(0, 212, 255, 0.25);
    }
    .permission-box {
        background: rgba(15, 23, 42, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        padding: 1rem;
        transition: all 0.2s ease;
    }
    .permission-box:hover {
        border-color: rgba(0, 212, 255, 0.3);
        background: rgba(15, 23, 42, 0.85);
    }
</style>

<div class="admin-form-wrapper">
    <div class="container" style="max-width: 800px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <a href="{{ route('admin.users.index') }}" class="text-info text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Admin Management
                </a>
                <h1 class="h3 fw-bold text-white mt-1 mb-0">Create Administrator Account</h1>
            </div>
        </div>

        @if($errors->any())
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4" style="background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.3) !important; color: #fca5a5;">
                <div class="fw-bold mb-1"><i class="fas fa-exclamation-circle me-1"></i> Please correct the following errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="form-card p-4 p-md-5">
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf

                <div class="row g-4">
                    <!-- Name -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-dark" value="{{ old('name') }}" required placeholder="e.g. John Doe">
                    </div>

                    <!-- Email -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-dark" value="{{ old('email') }}" required placeholder="e.g. john@cypherlab.in">
                    </div>

                    <!-- Phone -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">Phone Number (Optional)</label>
                        <input type="text" name="phone" class="form-control form-control-dark" value="{{ old('phone') }}" placeholder="+91 ...">
                    </div>

                    <!-- Password -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">Initial Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-dark" required placeholder="Minimum 8 characters">
                    </div>

                    <!-- Confirm Password -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control form-control-dark" required placeholder="Retype password">
                    </div>

                    <!-- Permissions Section -->
                    <div class="col-12 pt-2">
                        <h2 class="h6 text-info fw-bold text-uppercase tracking-wider mb-3">
                            <i class="fas fa-key me-1"></i> Independent Role & Permission Controls
                        </h2>

                        <div class="row g-3">
                            <!-- Account Active -->
                            <div class="col-md-6">
                                <div class="permission-box">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="isActiveCheck" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                        <label class="form-check-label text-white fw-semibold" for="isActiveCheck">
                                            Active Account (<code>is_active</code>)
                                        </label>
                                    </div>
                                    <div class="text-white-50 small ps-4">
                                        Determines if account is operational. When off, active sessions terminate.
                                    </div>
                                </div>
                            </div>

                            <!-- Login Access -->
                            <div class="col-md-6">
                                <div class="permission-box">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="can_login" id="canLoginCheck" value="1" {{ old('can_login', true) ? 'checked' : '' }}>
                                        <label class="form-check-label text-white fw-semibold" for="canLoginCheck">
                                            Login Allowed (<code>can_login</code>)
                                        </label>
                                    </div>
                                    <div class="text-white-50 small ps-4">
                                        Allows authentication into CypherLab admin portals.
                                    </div>
                                </div>
                            </div>

                            <!-- Blog Creation -->
                            <div class="col-md-6">
                                <div class="permission-box">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="can_create_blogs" id="canCreateBlogsCheck" value="1" {{ old('can_create_blogs', true) ? 'checked' : '' }}>
                                        <label class="form-check-label text-white fw-semibold" for="canCreateBlogsCheck">
                                            Blog Publishing (<code>can_create_blogs</code>)
                                        </label>
                                    </div>
                                    <div class="text-white-50 small ps-4">
                                        Permits creating, editing, and publishing engineering blog posts.
                                    </div>
                                </div>
                            </div>

                            <!-- Super Admin -->
                            <div class="col-md-6">
                                <div class="permission-box" style="border-color: rgba(168, 85, 247, 0.3);">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" name="is_super_admin" id="isSuperAdminCheck" value="1" {{ old('is_super_admin', false) ? 'checked' : '' }}>
                                        <label class="form-check-label text-purple fw-semibold" for="isSuperAdminCheck">
                                            <i class="fas fa-crown me-1"></i> Super Admin Role
                                        </label>
                                    </div>
                                    <div class="text-white-50 small ps-4">
                                        Grants full administrative access including managing other administrators.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="col-12 pt-3 d-flex justify-content-between align-items-center">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary rounded-pill text-white-50 btn-sm">Cancel</a>
                        <button type="submit" class="btn btn-info px-4 rounded-pill fw-semibold">
                            <i class="fas fa-user-check me-1"></i> Create Administrator
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
