@extends('layouts.app')

@section('title', 'Privacy Policy - ' . config('site.name'))
@section('meta_description', 'Read the Privacy Policy of ' . config('site.name') . '. Learn how client-side developer tools, server-assisted PDF tools, Google Analytics, Google AdSense, and contact data are handled.')

@push('schema')
{!! \App\Services\SeoService::generateWebSiteSchema() !!}
{!! \App\Services\SeoService::generateBreadcrumbSchema([
    'Home' => route('home'),
    'Privacy Policy' => route('privacy'),
]) !!}
@endpush

@section('content')
<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-info text-decoration-none"><i class="fas fa-home me-1"></i>Home</a></li>
            <li class="breadcrumb-item active text-white" aria-current="page">Privacy Policy</li>
        </ol>
    </nav>

    <!-- Header Hero -->
    <div class="row align-items-center mb-5">
        <div class="col-lg-10">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-info bg-opacity-10 border border-info border-opacity-25 text-info mb-3">
                <i class="fas fa-shield-alt"></i> Privacy & Transparency Guarantee
            </div>
            <h1 class="display-4 fw-bold text-white mb-3">Privacy Policy</h1>
            <p class="lead text-white-50 mb-0">
                Last updated: <strong>December 11, 2026</strong>. This Privacy Policy explains how <strong>{{ config('site.name') }}</strong>, operated by <strong>{{ config('site.developer.name') }}</strong> ({{ config('site.developer.alias') }}), handles data across our browser-based utilities, server-assisted PDF tools, contact form, analytics, and advertising technologies.
            </p>
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Client-Side Architecture -->
            <div class="card bg-dark border-info border-opacity-25 p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-info bg-opacity-10 rounded-3 text-info">
                        <i class="fas fa-microchip fa-2x" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">1. Client-Side Developer Tools</h2>
                        <span class="badge bg-success bg-gradient">Browser-Based Execution</span>
                    </div>
                </div>
                <p class="text-white-50">
                    Developer utilities—including our <strong>QR Code Generator</strong>, <strong>Image Compressor</strong>, <strong>JSON Alchemist</strong> (and JSON sub-tools), <strong>Password Generator</strong>, <strong>Base64 Vanguard</strong> (and Base64 sub-tools), <strong>Case Alchemy</strong>, <strong>Chromatic Studio</strong>, and <strong>URI Envoy</strong>—execute locally in your web browser using standard Web APIs.
                </p>
                <div class="alert alert-dark border-secondary text-white-50 rounded-3 mb-0">
                    <i class="fas fa-check-circle text-success me-2" aria-hidden="true"></i>
                    <strong>In-browser processing:</strong> Text, code snippets, passwords, and images processed inside these client-side utilities are not uploaded to CypherLab servers or saved in our database.
                </div>
            </div>

            <!-- PDF Tools Privacy -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-primary bg-opacity-10 rounded-3 text-primary">
                        <i class="fas fa-file-pdf fa-2x" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">2. Server-Assisted PDF &amp; OCR Tools</h2>
                        <span class="badge bg-secondary">Temporary Server Storage</span>
                    </div>
                </div>
                <p class="text-white-50">
                    PDF utilities (<strong>PDF Merge</strong>, <strong>PDF Split</strong>, <strong>Word to PDF</strong>, <strong>PDF to Word</strong>, <strong>Image to PDF</strong>, <strong>PDF OCR</strong>, and <strong>PDF Watermark</strong>) upload files over HTTPS to temporary server storage under generated UUID filenames so they can be processed:
                </p>
                <ul class="text-white-50 mb-0">
                    <li class="mb-2"><strong class="text-white">Output Cleanup:</strong> Generated output files (and ZIP archives on PDF Split) are configured for deletion after download delivery. <strong>PDF Merge</strong> and <strong>PDF Watermark</strong> delete uploaded source files once processing finishes, and <strong>PDF OCR</strong> deletes the session upload folder immediately after extraction or on error.</li>
                    <li class="mb-2"><strong class="text-white">Abandoned Sessions:</strong> If you upload files in a multi-step tool (such as Word to PDF, PDF to Word, Image to PDF, or PDF Split) and leave before completing conversion or download, temporary files may remain in server temp directories until cleared.</li>
                    <li><strong class="text-white">Third-Party OCR API:</strong> On <strong>PDF OCR</strong>, if an uploaded PDF has no extractable embedded text or if you upload a scanned image, the file is transmitted to the third-party <strong>OCR.space API</strong> for character recognition.</li>
                </ul>
            </div>

            <!-- Information We Collect -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-warning bg-opacity-10 rounded-3 text-warning">
                        <i class="fas fa-database fa-2x" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">3. Information We Collect</h2>
                    </div>
                </div>
                <h3 class="h6 text-info mb-2">A. Contact Form Submissions</h3>
                <p class="text-white-50 mb-3">
                    When you submit the <a href="{{ route('contact') }}" class="text-info text-decoration-none">Contact Form</a>, we collect your name, email address, subject, message, and IP address, and record the submission in our application logs so we can review and respond to your inquiry.
                </p>

                <h3 class="h6 text-info mb-2">B. Optional Account &amp; Google Sign-In Data</h3>
                <p class="text-white-50 mb-3">
                    If you register an account or sign in using Google OAuth, we collect basic profile details: name, email address, profile picture URL (when provided), and authentication credentials required to maintain your session.
                </p>

                <h3 class="h6 text-info mb-2">C. Infrastructure &amp; Server Logs</h3>
                <p class="text-white-50 mb-0">
                    Our hosting infrastructure and Cloudflare CDN/security layer process standard HTTP request metadata (such as IP address, browser user-agent, requested URL, status code, and timestamp) for security filtering, DDoS mitigation, and error diagnostics.
                </p>
            </div>

            <!-- Analytics, Advertising & Cookies -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-info bg-opacity-10 rounded-3 text-info">
                        <i class="fas fa-cookie-bite fa-2x" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">4. Cookies, Analytics &amp; Advertising</h2>
                    </div>
                </div>
                <ul class="text-white-50 mb-0">
                    <li class="mb-2"><strong class="text-white">Essential Session &amp; Security Cookies:</strong> CypherLab sets essential session and CSRF protection cookies (such as <code>XSRF-TOKEN</code> and the Laravel session cookie) to keep multi-step tool sessions, contact forms, and optional logins working safely.</li>
                    <li class="mb-2"><strong class="text-white">Google Analytics (<code>G-95ZYXBPQF8</code>):</strong> Public pages load Google Analytics (<code>gtag.js</code>) to measure page views and aggregate traffic patterns. Google Analytics may set cookies (such as <code>_ga</code>) and receive usage and device information in accordance with Google's privacy practices.</li>
                    <li class="mb-2"><strong class="text-white">Google AdSense &amp; Advertising Cookies:</strong> When Google AdSense is enabled on CypherLab, third-party vendors, including Google, use cookies to serve ads based on a user's prior visits to this website or other websites. Google's use of advertising cookies enables it and its partners to serve ads to users based on their visit to CypherLab and/or other sites on the Internet.</li>
                    <li><strong class="text-white">Advertising Choices &amp; Opt-Out:</strong> Users may opt out of personalized advertising by visiting <a href="https://adssettings.google.com/" target="_blank" rel="noopener noreferrer" class="text-info text-decoration-none">Google Ads Settings</a>, learn how Google uses information from sites that use its services at <a href="https://policies.google.com/technologies/ads" target="_blank" rel="noopener noreferrer" class="text-info text-decoration-none">Google Advertising Privacy &amp; Terms</a>, or opt out of participating third-party vendors' personalized ads via <a href="https://optout.aboutads.info/" target="_blank" rel="noopener noreferrer" class="text-info text-decoration-none">YourAdChoices</a>.</li>
                </ul>
            </div>

            <!-- GDPR & CCPA Rights -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="p-3 bg-success bg-opacity-10 rounded-3 text-success">
                        <i class="fas fa-user-shield fa-2x"></i>
                    </div>
                    <div>
                        <h2 class="h4 fw-bold text-white mb-1">5. Your Data Protection Rights (GDPR & CCPA)</h2>
                    </div>
                </div>
                <p class="text-white-50">
                    Regardless of location, users enjoy rights regarding personal information stored in account profiles:
                </p>
                <div class="row g-3 text-white-50">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-dark border border-secondary">
                            <strong class="text-white d-block mb-1"><i class="fas fa-eye text-info me-1"></i> Access & Export</strong>
                            Request a copy of any personal profile data associated with your registered email.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 bg-dark border border-secondary">
                            <strong class="text-white d-block mb-1"><i class="fas fa-trash-alt text-danger me-1"></i> Right to Deletion</strong>
                            Request immediate account termination and total erasure of stored profile info.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contact & Policy Updates -->
            <div class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow">
                <h2 class="h4 fw-bold text-white mb-3">6. Questions & Contact</h2>
                <p class="text-white-50 mb-3">
                    If you have questions regarding this Privacy Policy or data security practices, please contact the site author directly:
                </p>
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <a href="{{ route('contact') }}" class="btn btn-info rounded-pill"><i class="fas fa-envelope me-2"></i>Contact Us Form</a>
                    <a href="mailto:{{ config('site.contact.email') }}" class="btn btn-outline-light rounded-pill"><i class="fas fa-paper-plane me-2"></i>{{ config('site.contact.email') }}</a>
                </div>
            </div>
        </div>

        <!-- Sidebar Summary -->
        <div class="col-lg-4">
            <div class="card bg-dark border-info border-opacity-25 p-4 rounded-4 shadow mb-4 sticky-top" style="top: 100px;">
                <h3 class="h5 fw-bold text-white mb-3"><i class="fas fa-lock text-info me-2"></i>Privacy Summary</h3>
                <hr class="border-secondary mb-3">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <i class="fas fa-shield-alt text-success fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">100% Client-Side</strong>
                        <small class="text-white-50">Browser-based data processing for maximum privacy.</small>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3 mb-3">
                    <i class="fas fa-ban text-danger fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">No Data Mining</strong>
                        <small class="text-white-50">We never sell, rent, or monetize your inputs or text.</small>
                    </div>
                </div>
                <div class="d-flex align-items-start gap-3 mb-4">
                    <i class="fas fa-user-check text-info fs-5 mt-1"></i>
                    <div>
                        <strong class="text-white d-block">Architect</strong>
                        <small class="text-white-50">{{ config('site.developer.name') }} ({{ config('site.developer.alias') }})</small>
                    </div>
                </div>
                <a href="{{ route('contact') }}" class="btn btn-outline-info w-100 rounded-pill btn-sm">
                    <i class="fas fa-headset me-1"></i> Have Questions? Contact Us
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
