@extends('layouts.app')

@section('title', 'Author Profile Management – CypherLabs')

@section('content')
<style>
    .profile-manager-wrapper {
        background: #070913;
        min-height: calc(100vh - 120px);
        padding: 3rem 1rem;
        color: #f8fafc;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
    }
    .profile-card {
        background: rgba(13, 18, 33, 0.95);
        border: 1px solid rgba(0, 212, 255, 0.2);
        border-radius: 18px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
    }
    .missing-badge {
        background: rgba(239, 68, 68, 0.15);
        border: 1px solid rgba(239, 68, 68, 0.4);
        color: #fca5a5;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .verified-badge {
        background: rgba(34, 197, 94, 0.15);
        border: 1px solid rgba(34, 197, 94, 0.4);
        color: #86efac;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .form-control-dark {
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(255, 255, 255, 0.15);
        color: #ffffff;
        border-radius: 10px;
        padding: 0.75rem 1rem;
    }
    .form-control-dark:focus {
        background: rgba(15, 23, 42, 0.95);
        border-color: #00d4ff;
        color: #ffffff;
        box-shadow: 0 0 15px rgba(0, 212, 255, 0.25);
    }
    .avatar-preview-box {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: linear-gradient(135deg, #00d4ff, #a855f7);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.2rem;
        font-weight: 700;
        color: #ffffff;
        overflow: hidden;
        border: 2px solid rgba(0, 212, 255, 0.4);
    }
</style>

<div class="profile-manager-wrapper">
    <div class="container" style="max-width: 860px;">
        <!-- Breadcrumb / Nav -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <a href="{{ route('dashboard') }}" class="text-info text-decoration-none small">
                    <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                </a>
                <h1 class="h3 fw-bold text-white mt-1 mb-0">Author Profile & E-E-A-T Verification</h1>
            </div>
            @if($currentUser->isSuperAdmin())
                <a href="{{ route('admin.profile.index') }}" class="btn btn-outline-info btn-sm rounded-pill">
                    <i class="fas fa-users-cog me-1"></i> Manage All Authors
                </a>
            @endif
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4" style="background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.3) !important; color: #86efac;">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4" style="background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.3) !important; color: #fde68a;">
                <div class="d-flex align-items-start gap-2">
                    <i class="fas fa-exclamation-triangle mt-1"></i>
                    <div>
                        <strong>Action Required:</strong> {{ session('warning') }}
                    </div>
                </div>
            </div>
        @endif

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

        <!-- Profile Card -->
        <div class="profile-card p-4 p-md-5">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4 pb-3 border-bottom border-secondary border-opacity-25">
                <div class="d-flex align-items-center gap-3">
                    <div class="avatar-preview-box">
                        @if($profile->avatar)
                            <img src="{{ $profile->avatar_url }}" alt="{{ $profile->full_name }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            {{ strtoupper(substr($targetUser->name, 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <h2 class="h5 fw-bold text-white mb-1">
                            {{ $profile->full_name ?: $targetUser->name }}
                            @if($targetUser->id !== $currentUser->id)
                                <span class="badge bg-purple ms-2" style="font-size: 0.7rem;">Super Admin Edit Mode</span>
                            @endif
                        </h2>
                        <div class="small text-white-50">{{ $targetUser->email }}</div>
                    </div>
                </div>

                <div>
                    @if(empty($missingFields))
                        <span class="verified-badge"><i class="fas fa-check-circle"></i> Eligible to Publish</span>
                    @else
                        <span class="missing-badge"><i class="fas fa-lock"></i> Blog Creation Blocked</span>
                    @endif
                </div>
            </div>

            @if(!empty($missingFields))
                <div class="p-3 rounded-3 mb-4" style="background: rgba(239, 68, 68, 0.1); border: 1px dashed rgba(239, 68, 68, 0.4);">
                    <div class="text-white small fw-bold mb-2">
                        <i class="fas fa-info-circle text-danger me-1"></i> Missing Required Author Details:
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        @foreach($missingFields as $key => $field)
                            <span class="missing-badge"><i class="fas fa-times-circle"></i> {{ $field }}</span>
                        @endforeach
                    </div>
                    <div class="text-white-50 small mt-2">
                        Google E-E-A-T and CypherLab editorial standards require complete author identification before creating or publishing engineering articles.
                    </div>
                </div>
            @endif

            <form action="{{ route('admin.profile.update', ['id' => $targetUser->id]) }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row g-3">
                    <!-- Full Name -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">
                            Full Legal / Professional Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="full_name" class="form-control form-control-dark" value="{{ old('full_name', $profile->full_name ?: $targetUser->name) }}" required placeholder="e.g. Brijesh Verma">
                        <div class="form-text text-white-50 small">Displayed as the authoritative article author across CypherLab.</div>
                    </div>

                    <!-- Professional Title -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">
                            Professional Title <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="title" class="form-control form-control-dark" value="{{ old('title', $profile->title ?: config('site.developer.title')) }}" required placeholder="e.g. Full-Stack Software Engineer & Technical Author">
                        <div class="form-text text-white-50 small">Used in Article Schema.org structured data (jobTitle).</div>
                    </div>

                    <!-- Short Bio -->
                    <div class="col-12">
                        <label class="form-label text-white small fw-semibold">
                            Short Biography <span class="text-danger">*</span>
                        </label>
                        <textarea name="bio" rows="4" class="form-control form-control-dark" required placeholder="Describe your technical background, areas of expertise, and engineering focus...">{{ old('bio', $profile->bio ?: config('site.developer.bio')) }}</textarea>
                        <div class="form-text text-white-50 small">Appears in author footer cards on all articles authored by you.</div>
                    </div>

                    <!-- Profile Photo -->
                    <div class="col-12">
                        <label class="form-label text-white small fw-semibold">
                            Author Profile Photo <span class="text-danger">*</span>
                            @if($profile->avatar)
                                <span class="text-success small ms-2"><i class="fas fa-check"></i> Current photo uploaded</span>
                            @endif
                        </label>
                        <input type="file" name="avatar" class="form-control form-control-dark" accept="image/png,image/jpeg,image/webp">
                        <div class="form-text text-white-50 small">PNG, JPG, or WebP (max 2MB). A clear portrait elevates publication authoritativeness.</div>
                    </div>

                    <!-- Social Profiles Header -->
                    <div class="col-12 pt-2">
                        <div class="text-info fw-bold small text-uppercase tracking-wider">
                            <i class="fas fa-link me-1"></i> Verified Professional Links <span class="text-danger">* (At least one required)</span>
                        </div>
                    </div>

                    <!-- GitHub URL -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">
                            <i class="fab fa-github me-1"></i> GitHub Profile URL
                        </label>
                        <input type="url" name="github_url" class="form-control form-control-dark" value="{{ old('github_url', $profile->github_url) }}" placeholder="https://github.com/yourusername">
                    </div>

                    <!-- LinkedIn URL -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">
                            <i class="fab fa-linkedin me-1"></i> LinkedIn Profile URL
                        </label>
                        <input type="url" name="linkedin_url" class="form-control form-control-dark" value="{{ old('linkedin_url', $profile->linkedin_url) }}" placeholder="https://linkedin.com/in/yourusername">
                    </div>

                    <!-- Twitter / X URL (Optional) -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">
                            <i class="fab fa-x-twitter me-1"></i> X / Twitter URL <span class="text-white-50">(Optional)</span>
                        </label>
                        <input type="url" name="twitter_url" class="form-control form-control-dark" value="{{ old('twitter_url', $profile->twitter_url) }}" placeholder="https://x.com/yourhandle">
                    </div>

                    <!-- Website URL (Optional) -->
                    <div class="col-md-6">
                        <label class="form-label text-white small fw-semibold">
                            <i class="fas fa-globe me-1"></i> Personal Website / Portfolio <span class="text-white-50">(Optional)</span>
                        </label>
                        <input type="url" name="website_url" class="form-control form-control-dark" value="{{ old('website_url', $profile->website_url) }}" placeholder="https://yourdomain.com">
                    </div>

                    <!-- Submit Button -->
                    <div class="col-12 pt-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="text-white-50 small">
                            All details are protected by CypherLab author security policies.
                        </div>
                        <button type="submit" class="btn btn-info px-4 py-2 rounded-pill fw-semibold">
                            <i class="fas fa-save me-1"></i> Save Author Profile
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
