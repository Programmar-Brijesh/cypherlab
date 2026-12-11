@extends('layouts.app')

@section('title', 'About CypherLab | Brijesh Verma — Programmer Brijesh')
@section('meta_description', 'Learn about CypherLab, a developer utility and software engineering platform created by Brijesh Verma (Programmer Brijesh), featuring practical tools and technical guides.')
@section('canonical', route('about'))

@push('schema')
@php
    $aboutGraph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => url('/') . '/#website',
                'url' => url('/'),
                'name' => config('site.name', 'CypherLab'),
                'description' => config('site.description'),
                'publisher' => [
                    '@id' => url('/') . '/#author',
                ],
            ],
            [
                '@type' => 'AboutPage',
                '@id' => route('about') . '#webpage',
                'url' => route('about'),
                'name' => 'About CypherLab | Brijesh Verma — Programmer Brijesh',
                'description' => 'Learn about CypherLab, a developer utility and software engineering platform created by Brijesh Verma (Programmer Brijesh), featuring practical tools and technical guides.',
                'isPartOf' => [
                    '@id' => url('/') . '/#website',
                ],
                'about' => [
                    '@id' => url('/') . '/#author',
                ],
                'mainEntity' => [
                    '@id' => url('/') . '/#author',
                ],
            ],
            [
                '@type' => 'Person',
                '@id' => url('/') . '/#author',
                'name' => 'Brijesh Verma',
                'alternateName' => 'Programmer Brijesh',
                'jobTitle' => 'Founder and Creator of CypherLab',
                'description' => 'Computer Science Engineering student and PHP/Laravel developer with under one year of professional experience.',
                'url' => route('about'),
                'sameAs' => [
                    'https://github.com/Programmar-Brijesh',
                    'https://www.linkedin.com/in/brijesh-verma-2038bb294/',
                    'https://www.instagram.com/brijesh.zip/',
                ],
                'knowsAbout' => [
                    'PHP',
                    'Laravel',
                    'JavaScript',
                    'MySQL',
                    'REST API Development',
                    'Shopify App Development',
                    'Amazon Selling Partner API (SP-API)',
                    'Flutter',
                    'Dart',
                    'Firebase',
                    'Web Application Development',
                    'SaaS Application Development',
                    'Developer Utilities',
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($aboutGraph, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}</script>
{!! \App\Services\SeoService::generateBreadcrumbSchema([
    'Home' => route('home'),
    'About ' . config('site.name') => route('about'),
]) !!}
@endpush

@section('content')
<div class="container py-5">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-info text-decoration-none">Home</a></li>
            <li class="breadcrumb-item active text-white" aria-current="page">About</li>
        </ol>
    </nav>

    <!-- 1. About CypherLab -->
    <section class="row align-items-center mb-5">
        <div class="col-lg-9">
            <h1 class="display-4 fw-bold text-white mb-3">About {{ config('site.name') }}</h1>
            <p class="lead text-white-50 mb-0">
                {{ config('site.name') }} is an independent developer utility and software engineering platform built to make practical web tools and Laravel technical guides straightforward and accessible—without required signups or unnecessary clutter.
            </p>
        </div>
    </section>

    <!-- 2. Meet the Creator -->
    <section class="card bg-dark border-secondary p-4 p-md-5 rounded-4 shadow mb-4">
        <div class="row align-items-center">
            <div class="col-md-3 text-center mb-4 mb-md-0">
                <div class="mx-auto rounded-circle bg-primary bg-gradient d-flex align-items-center justify-content-center text-white display-3 fw-bold shadow" style="width: 120px; height: 120px;" aria-hidden="true">
                    BV
                </div>
            </div>
            <div class="col-md-9">
                <span class="badge bg-primary px-3 py-2 rounded-pill mb-2">Founder &amp; Creator of CypherLab</span>
                <h2 class="h3 fw-bold text-white mb-1">Meet the Creator: Brijesh Verma</h2>
                <p class="h6 text-info mb-3">Known online as <strong>Programmer Brijesh</strong></p>
                <p class="text-white-50 mb-2">
                    Hi, I'm Brijesh Verma, a Computer Science Engineering student and PHP/Laravel developer with under one year of professional experience. I created and maintain {{ config('site.name') }} as a personal, creator-led platform where I build everyday developer utilities and document practical backend engineering solutions.
                </p>
                <p class="text-white-50 mb-0">
                    Rather than publishing generic summaries, I write from hands-on implementation work—testing code locally, documenting real edge cases, and keeping tool behavior transparent.
                </p>
            </div>
        </div>
    </section>

    <div class="row g-4 mb-4">
        <!-- 3. Technical Background -->
        <div class="col-lg-6">
            <section class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                <h2 class="h4 fw-bold text-white mb-3"><i class="fas fa-terminal text-info me-2" aria-hidden="true"></i>Technical Background</h2>
                <p class="text-white-50 small mb-3">
                    My day-to-day development focuses on backend web engineering, API integrations, and cross-platform app development across these technologies and areas of practical work:
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">PHP</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Laravel</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">JavaScript</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">MySQL</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">REST API Development</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Shopify App Development</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Amazon SP-API</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Flutter &amp; Dart</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Firebase</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Web &amp; SaaS Applications</span>
                    <span class="badge bg-secondary bg-opacity-50 border border-secondary text-light px-3 py-2">Developer Utilities &amp; Automation</span>
                </div>
            </section>
        </div>

        <!-- 4. What I Build -->
        <div class="col-lg-6">
            <section class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                <h2 class="h4 fw-bold text-white mb-3"><i class="fas fa-layer-group text-info me-2" aria-hidden="true"></i>What I Build</h2>
                <ul class="text-white-50 small mb-0 ps-3">
                    <li class="mb-2"><strong class="text-white">Laravel-Based SaaS &amp; Web Applications:</strong> Multi-route web applications, authentication workflows, background queues, and MySQL-backed platforms.</li>
                    <li class="mb-2"><strong class="text-white">E-Commerce &amp; Marketplace Integrations:</strong> Shopify app integrations and Amazon Selling Partner API (SP-API) data and workflow integrations.</li>
                    <li class="mb-2"><strong class="text-white">API-Driven &amp; Mobile Applications:</strong> REST API backends paired with Flutter, Dart, and Firebase mobile or web clients.</li>
                    <li><strong class="text-white">Developer Utilities:</strong> Lightweight encoding, formatting, validation, and document-processing tools designed for quick daily use.</li>
                </ul>
            </section>
        </div>
    </div>

    <!-- 5. What You'll Find on CypherLab -->
    <section class="mb-4">
        <h2 class="h4 fw-bold text-white mb-3">What You'll Find on {{ config('site.name') }}</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                    <h3 class="h5 fw-bold text-white mb-2"><i class="fas fa-laptop-code text-primary me-2" aria-hidden="true"></i>Browser-Based Developer Utilities</h3>
                    <p class="text-white-50 small mb-3">
                        Tools for JSON formatting, RFC 8259 validation, TypeScript interface generation, Base64/UTF-8 and URL-safe encoding, QR generation, image compression, password generation, text case conversion, color conversion, and URI encoding—running locally in your browser.
                    </p>
                    <a href="{{ route('home') }}" class="text-info small text-decoration-none fw-semibold">Browse Developer Tools &rarr;</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                    <h3 class="h5 fw-bold text-white mb-2"><i class="fas fa-file-pdf text-info me-2" aria-hidden="true"></i>Server-Assisted PDF Tools</h3>
                    <p class="text-white-50 small mb-3">
                        Utilities for merging, splitting, watermarking, OCR text extraction, and Word/image conversion. Unlike the browser-based tools, PDF utilities upload files over HTTPS to temporary server storage for processing (with OCR.space fallback for scanned OCR).
                    </p>
                    <a href="{{ route('pdf.tools') }}" class="text-info small text-decoration-none fw-semibold">Explore PDF Tools &rarr;</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                    <h3 class="h5 fw-bold text-white mb-2"><i class="fas fa-book-open text-warning me-2" aria-hidden="true"></i>Laravel &amp; Engineering Guides</h3>
                    <p class="text-white-50 small mb-3">
                        In-depth technical articles covering Laravel middleware lifecycle, Eloquent memory optimization, N+1 query debugging, queue job retries/timeouts, and API authentication patterns.
                    </p>
                    <a href="{{ route('blog.index') }}" class="text-info small text-decoration-none fw-semibold">Read Engineering Blog &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <div class="row g-4">
        <!-- 6. Editorial Approach -->
        <div class="col-lg-6">
            <section class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                <h2 class="h4 fw-bold text-white mb-3"><i class="fas fa-check-double text-success me-2" aria-hidden="true"></i>Editorial Approach</h2>
                <p class="text-white-50 small mb-3">
                    Every tool page and technical guide on {{ config('site.name') }} is written to document real behavior, supported formats, and known limitations honestly—without inflated accuracy claims or hidden caveats.
                </p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="{{ route('editorial.policy') }}" class="text-info small text-decoration-none fw-semibold">Read Editorial Policy &rarr;</a>
                    <a href="{{ route('privacy') }}" class="text-info small text-decoration-none fw-semibold">Read Privacy Policy &rarr;</a>
                </div>
            </section>
        </div>

        <!-- 7. Connect With Me & 8. Contact -->
        <div class="col-lg-6">
            <section class="card bg-dark border-secondary h-100 p-4 rounded-4 shadow-sm">
                <h2 class="h4 fw-bold text-white mb-3"><i class="fas fa-share-alt text-info me-2" aria-hidden="true"></i>Connect &amp; Contact</h2>
                <p class="text-white-50 small mb-3">
                    You can follow my development work on these profiles or reach out directly for bug reports, tool suggestions, or article corrections:
                </p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="https://github.com/Programmar-Brijesh" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light btn-sm rounded-pill">
                        <i class="fab fa-github me-1" aria-hidden="true"></i> GitHub (Programmar-Brijesh)
                    </a>
                    <a href="https://www.linkedin.com/in/brijesh-verma-2038bb294/" target="_blank" rel="noopener noreferrer" class="btn btn-outline-info btn-sm rounded-pill">
                        <i class="fab fa-linkedin me-1" aria-hidden="true"></i> LinkedIn
                    </a>
                    <a href="https://www.instagram.com/brijesh.zip/" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-pill text-white">
                        <i class="fab fa-instagram me-1" aria-hidden="true"></i> Instagram (@brijesh.zip)
                    </a>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <a href="{{ route('contact') }}" class="btn btn-info btn-sm rounded-pill">
                        <i class="fas fa-envelope me-1" aria-hidden="true"></i> Contact Page
                    </a>
                    <a href="mailto:{{ config('site.contact.email') }}" class="text-info small text-decoration-none ms-1">{{ config('site.contact.email') }}</a>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
