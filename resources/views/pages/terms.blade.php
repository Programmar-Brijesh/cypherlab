@extends('layouts.app')

@section('title', 'Terms of Service - ' . config('site.name'))
@section('meta_description', 'Read the Terms of Service for using ' . config('site.name') . ' browser-based developer tools, server-assisted PDF utilities, and technical guides.')

@push('schema')
{!! \App\Services\SeoService::generateWebSiteSchema() !!}
{!! \App\Services\SeoService::generateBreadcrumbSchema([
    'Home' => route('home'),
    'Terms of Service' => route('terms'),
]) !!}
@endpush

@section('content')
<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-info text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
            <li class="breadcrumb-item active text-white" aria-current="page">Terms of Service</li>
        </ol>
    </nav>

    <!-- Header Hero -->
    <div class="row align-items-center mb-5">
        <div class="col-lg-10">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-3">
                <i class="fas fa-gavel"></i> Terms & Service Agreement
            </div>
            <h1 class="display-4 fw-bold text-white mb-3">Terms of Service</h1>
            <p class="lead text-white-50 mb-0">
                Effective date: <strong>December 11, 2026</strong>. Please read these terms before using developer tools, PDF utilities, optional user accounts, or technical content on <strong>{{ config('site.name') }}</strong>.
            </p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <!-- Acceptance of Terms -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <h2 class="h4 fw-bold text-white mb-3">1. Acceptance of Terms</h2>
                <p class="text-white-50 mb-0">
                    By accessing or using <strong>{{ config('site.name') }}</strong>, you agree to be bound by these Terms of Service and our <a href="{{ route('privacy') }}" class="text-info text-decoration-none fw-semibold">Privacy Policy</a>. If you do not agree to all terms, you may not access or use our services.
                </p>
            </div>

            <!-- Use of Tools & Acceptable Use -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <h2 class="h4 fw-bold text-white mb-3">2. Use of Developer Tools, PDF Utilities &amp; Acceptable Use</h2>
                <p class="text-white-50">
                    <strong>{{ config('site.name') }}</strong> provides browser-based developer utilities (such as QR generation, image compression, JSON formatting, password generation, and Base64/URL encoding) alongside server-assisted PDF utilities (merging, splitting, Word/image conversion, OCR text extraction, and watermarking).
                </p>
                <ul class="text-white-50 mb-0">
                    <li class="mb-2"><strong class="text-white">Permitted Use:</strong> You may use the tools and read technical guides for personal, educational, open-source, or commercial workflows at no charge.</li>
                    <li class="mb-2"><strong class="text-white">Prohibited Activities:</strong> You agree not to attempt to breach site security, launch denial-of-service attacks, automate abusive bulk uploads, bypass tool upload limits, probe or exploit backend endpoints, or upload malware or unlawful material.</li>
                    <li><strong class="text-white">Optional Accounts:</strong> If you register an account (via email verification or Google OAuth), you are responsible for maintaining the confidentiality of your account access and activity.</li>
                </ul>
            </div>

            <!-- User Content, Temporary Processing & Intellectual Property -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <h2 class="h4 fw-bold text-white mb-3">3. Uploaded Content, Ownership &amp; Temporary Processing</h2>
                <p class="text-white-50">
                    You retain full ownership of any text, code, images, or documents you process using {{ config('site.name') }}. By uploading a file to a server-assisted PDF or OCR tool, you confirm that you have the legal right and permission to process that content.
                </p>
                <ul class="text-white-50 mb-0">
                    <li class="mb-2"><strong class="text-white">Temporary Storage:</strong> Server-assisted PDF tools store uploaded and generated files temporarily under generated UUID paths to complete processing and download delivery, as detailed in our <a href="{{ route('privacy') }}" class="text-info text-decoration-none">Privacy Policy</a>. Do not use CypherLab as permanent file storage.</li>
                    <li class="mb-2"><strong class="text-white">Service Limitations:</strong> Tools enforce file-type and size limits (typically 10–50 MB depending on the PDF tool) and may not support encrypted, corrupted, or complex document structures.</li>
                    <li><strong class="text-white">Platform Intellectual Property:</strong> The {{ config('site.name') }} name, site design, application code, and original technical articles remain the intellectual property of {{ config('site.developer.name') }} ({{ config('site.developer.alias') }}). You may not republish or scrape entire articles without permission.</li>
                </ul>
            </div>

            <!-- Service Availability & Disclaimer of Warranties -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <h2 class="h4 fw-bold text-white mb-3">4. Service Availability &amp; Disclaimer of Warranties</h2>
                <p class="text-white-50 mb-0">
                    All tools, conversions, OCR outputs, and technical guides are provided <strong>"AS IS"</strong> and <strong>"AS AVAILABLE"</strong> without warranties of any kind, express or implied. {{ config('site.name') }} does not guarantee uninterrupted uptime, error-free conversions, or suitability for critical legal, financial, or archival workflows—always keep backups of original files and verify important outputs.
                </p>
            </div>

            <!-- Limitation of Liability -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <h2 class="h4 fw-bold text-white mb-3">5. Limitation of Liability</h2>
                <p class="text-white-50 mb-0">
                    To the extent permitted by applicable law, <strong>{{ config('site.name') }}</strong> and its operator <strong>{{ config('site.developer.name') }}</strong> shall not be liable for any indirect, incidental, consequential, or data-loss damages arising from your use of, or inability to use, the tools or generated outputs.
                </p>
            </div>

            <!-- Contact Information -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow">
                <h2 class="h4 fw-bold text-white mb-3">6. Contact Information</h2>
                <p class="text-white-50 mb-3">
                    If you have questions about these Terms of Service or need to report misuse, please reach out through our <a href="{{ route('contact') }}" class="text-info text-decoration-none">Contact Page</a>.
                </p>
                <a href="{{ route('contact') }}" class="btn btn-info rounded-pill"><i class="fas fa-envelope me-2" aria-hidden="true"></i>Contact Us</a>
            </div>
        </div>

        <!-- Sidebar Summary -->
        <div class="col-lg-4">
            <div class="card bg-dark border-secondary p-4 rounded-4 shadow sticky-top" style="top: 100px;">
                <h3 class="h5 fw-bold text-white mb-3"><i class="fas fa-info-circle text-info me-2"></i>Key Summary</h3>
                <hr class="border-secondary mb-3">
                <p class="text-white-50 small mb-3">
                    <strong class="text-white">100% Free Access:</strong> Commercial and personal use allowed.
                </p>
                <p class="text-white-50 small mb-3">
                    <strong class="text-white">Fair Use:</strong> No malicious automated abuse or scraping.
                </p>
                <p class="text-white-50 small mb-4">
                    <strong class="text-white">Author:</strong> {{ config('site.developer.name') }} ({{ config('site.developer.alias') }}).
                </p>
                <a href="{{ route('privacy') }}" class="btn btn-outline-info w-100 rounded-pill btn-sm mb-2">
                    <i class="fas fa-shield-alt me-1"></i> View Privacy Policy
                </a>
                <a href="{{ route('contact') }}" class="btn btn-outline-light w-100 rounded-pill btn-sm">
                    <i class="fas fa-headset me-1"></i> Contact Support
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
