@extends('layouts.app')

@section('title', 'Editorial Policy & Standards - ' . config('site.name'))
@section('meta_description', 'Learn about our editorial standards, code verification process, fact-checking methodology, and corrections policy at ' . config('site.name') . '.')

@push('schema')
{!! \App\Services\SeoService::generateWebSiteSchema() !!}
{!! \App\Services\SeoService::generateBreadcrumbSchema([
    'Home' => route('home'),
    'Editorial Policy' => route('editorial.policy'),
]) !!}
@endpush

@section('content')
<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-info text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
            <li class="breadcrumb-item active text-white" aria-current="page">Editorial Policy</li>
        </ol>
    </nav>

    <!-- Header Hero -->
    <div class="row align-items-center mb-5">
        <div class="col-lg-10">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-3">
                <i class="fas fa-certificate"></i> E-E-A-T Editorial Guidelines & Integrity
            </div>
            <h1 class="display-4 fw-bold text-white mb-3">Editorial Policy & Standards</h1>
            <p class="lead text-white-50 mb-0">
                At <strong>{{ config('site.name') }}</strong>, led by <strong>{{ config('site.developer.name') }}</strong> ({{ config('site.developer.alias') }}), we maintain rigorous technical accuracy, independent evaluation, and transparent engineering principles across every article, guide, and utility we publish.
            </p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Publication Mission -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-info bg-opacity-10 rounded-3 text-info">
                        <i class="fas fa-bullseye fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">1. Publication Mission & Purpose</h2>
                        <span class="badge bg-primary bg-gradient">Developer-First Engineering</span>
                    </div>
                </div>
                <p class="text-white-50">
                    {{ config('site.name') }} was founded to provide practical, production-tested software engineering tutorials, architectural deep dives, and instant browser-based developer utilities. Our content addresses real-world challenges faced by backend engineers, frontend developers, and system architects.
                </p>
                <p class="text-white-50 mb-0">
                    We prioritize depth, concrete code implementations, verifiable architecture patterns, and security best practices over surface-level overviews or generic fluff.
                </p>
            </div>

            <!-- Author Expertise & E-E-A-T Transparency -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-success bg-opacity-10 rounded-3 text-success">
                        <i class="fas fa-user-check fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">2. Author Expertise & Oversight (E-E-A-T)</h2>
                        <span class="badge bg-success bg-gradient">Human-Authored & Architected</span>
                    </div>
                </div>
                <p class="text-white-50">
                    Articles published on {{ config('site.name') }} are authored, reviewed, and maintained by <strong>{{ config('site.developer.name') }}</strong> (known as <em>{{ config('site.developer.alias') }}</em>), a Full-Stack Software Engineer with hands-on expertise across modern PHP, Laravel ecosystems, web security, and scalable distributed architectures.
                </p>
                <p class="text-white-50 mb-0">
                    Every tutorial reflects direct engineering experience. We do not publish automated, unverified content, and every recommendation is tested in real development environments before publication.
                </p>
            </div>

            <!-- Code Testing & Technical Verification -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-warning bg-opacity-10 rounded-3 text-warning">
                        <i class="fas fa-code-branch fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">3. Code Verification & Fact-Checking</h2>
                        <span class="badge bg-warning text-dark bg-gradient">Tested in Real Environments</span>
                    </div>
                </div>
                <ul class="text-white-50 mb-0 ps-3">
                    <li class="mb-2"><strong class="text-white">Reproducibility:</strong> All code examples, configuration snippets, and SQL queries are verified locally in clean environments before being included in our publications.</li>
                    <li class="mb-2"><strong class="text-white">Framework & Language Currency:</strong> Tutorials clearly state the framework versions (e.g., Laravel 11/12, PHP 8.2+) and external package versions to prevent version mismatch and security drift.</li>
                    <li class="mb-2"><strong class="text-white">Zero Synthetic Benchmarks:</strong> Performance comparisons and benchmarks represent actual profiling measurements (e.g., memory usage via <code>memory_get_peak_usage()</code> or execution timings), not fabricated claims.</li>
                    <li><strong class="text-white">Security by Design:</strong> Security tutorials adhere to OWASP guidelines, input validation rules, cryptographic best practices, and safe network isolation standards.</li>
                </ul>
            </div>

            <!-- Corrections Policy -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-danger bg-opacity-10 rounded-3 text-danger">
                        <i class="fas fa-wrench fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">4. Corrections & Maintenance Policy</h2>
                        <span class="badge bg-danger bg-gradient">Continuous Quality Auditing</span>
                    </div>
                </div>
                <p class="text-white-50">
                    Software ecosystems evolve rapidly. When breaking framework changes, security advisories, or bug reports affect an article:
                </p>
                <ul class="text-white-50 ps-3 mb-3">
                    <li class="mb-2"><strong class="text-white">Prompt Updates:</strong> Confirmed technical errors or deprecated APIs are corrected in the live article promptly.</li>
                    <li class="mb-2"><strong class="text-white">Change Transparency:</strong> Substantive corrections include updated dates and clarification notes where architectural assumptions changed.</li>
                    <li><strong class="text-white">Community Feedback:</strong> Readers are encouraged to report typos, broken code snippets, or API discrepancies via our dedicated contact page.</li>
                </ul>
                <p class="text-white-50 mb-0">
                    To submit a correction or suggest an improvement, reach out directly at <a href="mailto:{{ config('site.contact.email') }}" class="text-info text-decoration-none">{{ config('site.contact.email') }}</a> or through our <a href="{{ route('contact') }}" class="text-info text-decoration-none">Contact Form</a>.
                </p>
            </div>

            <!-- AI Usage & Editorial Integrity -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-purple bg-opacity-10 rounded-3 text-info">
                        <i class="fas fa-robot fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">5. AI Tools & Human Oversight Policy</h2>
                        <span class="badge bg-secondary bg-gradient">Accountable Editorial Governance</span>
                    </div>
                </div>
                <p class="text-white-50">
                    We believe in transparent disclosure regarding the use of modern developer tooling:
                </p>
                <ul class="text-white-50 ps-3 mb-0">
                    <li class="mb-2"><strong class="text-white">Assisted Drafting:</strong> AI assistance may be utilized for syntax research, grammar linting, or formatting. However, every architectural recommendation, code pattern, and technical explanation is audited and validated by human engineering leadership.</li>
                    <li class="mb-2"><strong class="text-white">No Automated Mass-Generation:</strong> We do not publish automated, unverified content or generic low-value summaries.</li>
                    <li><strong class="text-white">Editorial Accountability:</strong> The named author assumes full accountability for the accuracy, security, and integrity of all published content.</li>
                </ul>
            </div>
        </div>

        <!-- Sidebar Summary -->
        <div class="col-lg-4">
            <div class="card bg-dark border-info border-opacity-25 p-4 rounded-4 shadow mb-4 sticky-top" style="top: 100px;">
                <h3 class="h5 fw-bold text-white mb-3"><i class="fas fa-feather-alt text-info me-2"></i>Editorial Standards</h3>
                <hr class="border-secondary mb-3">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <i class="fas fa-check-circle text-success fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">Verified Code</strong>
                        <small class="text-white-50">Tested in real Laravel and PHP runtime environments.</small>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3 mb-3">
                    <i class="fas fa-user-shield text-info fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">Experienced Author</strong>
                        <small class="text-white-50">{{ config('site.developer.name') }} ({{ config('site.developer.title') }}).</small>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3 mb-3">
                    <i class="fas fa-sync-alt text-warning fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">Continuous Review</strong>
                        <small class="text-white-50">Articles updated for latest framework releases.</small>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3 mb-4">
                    <i class="fas fa-envelope-open-text text-danger fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">Open Corrections</strong>
                        <small class="text-white-50">Direct email access to report inaccuracies.</small>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <a href="{{ route('about') }}" class="btn btn-outline-info rounded-pill btn-sm">
                        <i class="fas fa-user me-1"></i> About the Author
                    </a>
                    <a href="{{ route('contact') }}" class="btn btn-info rounded-pill btn-sm">
                        <i class="fas fa-paper-plane me-1"></i> Submit Feedback
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
