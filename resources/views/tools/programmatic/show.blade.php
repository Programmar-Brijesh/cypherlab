@extends('layouts.app')

@section('title', $tool['seo_title'])
@section('meta_description', $tool['meta_description'])
@section('canonical', $canonicalUrl)

@push('schema')
{!! \App\Services\SeoService::generateSoftwareSchema($tool['name'], $tool['meta_description'], $canonicalUrl) !!}
{!! \App\Services\SeoService::generateBreadcrumbSchema($breadcrumbs) !!}
@if(!empty($tool['faqs']))
{!! \App\Services\SeoService::generateFaqSchema($tool['faqs']) !!}
@endif
@endpush

@section('content')

<style>
    .saas-prog-wrapper {
        --neon-accent: {{ $tool['accent_color'] ?? '#00d4ff' }};
        --neon-cyan: #06f7e3;
        --neon-blue: #00d4ff;
        --neon-purple: #a855f7;
        --neon-pink: #ff2e9e;
        --accent-gold: #ffcc44;
        --bg-dark: #070913;
        --bg-card: rgba(13, 18, 33, 0.85);
        --border-glass: rgba(0, 212, 255, 0.18);
        --border-glass-hover: rgba(0, 212, 255, 0.4);
        --text-main: #f8fafc;
        --text-muted: #94a3b8;

        background: var(--bg-dark);
        min-height: calc(100vh - 120px);
        padding: 2rem 1rem 5rem;
        position: relative;
        overflow: hidden;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        color: var(--text-main);
    }

    .prog-bg-grid {
        position: absolute;
        inset: 0;
        background-image: 
            linear-gradient(rgba(0, 212, 255, 0.03) 1px, transparent 1px),
            linear-gradient(90deg, rgba(0, 212, 255, 0.03) 1px, transparent 1px);
        background-size: 50px 50px;
        pointer-events: none;
    }

    .prog-ambient-glow {
        position: absolute;
        top: -150px;
        left: 50%;
        transform: translateX(-50%);
        width: 800px;
        height: 800px;
        background: radial-gradient(circle, rgba(0, 212, 255, 0.08) 0%, rgba(168, 85, 247, 0.04) 50%, transparent 70%);
        pointer-events: none;
    }

    .prog-container {
        max-width: 1140px;
        margin: 0 auto;
        position: relative;
        z-index: 2;
    }

    /* BREADCRUMB */
    .prog-breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.8rem;
        font-family: 'Fira Code', monospace;
        color: var(--text-muted);
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }
    .prog-breadcrumb a {
        color: var(--text-muted);
        text-decoration: none;
        transition: color 0.2s;
    }
    .prog-breadcrumb a:hover {
        color: var(--neon-accent);
    }
    .prog-breadcrumb-sep {
        color: rgba(255, 255, 255, 0.25);
    }
    .prog-breadcrumb-active {
        color: var(--neon-accent);
        font-weight: 600;
    }

    /* HERO HEADER */
    .prog-hero-box {
        text-align: center;
        margin-bottom: 2.5rem;
    }

    .prog-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 5px 14px;
        border-radius: 30px;
        background: rgba(0, 212, 255, 0.08);
        border: 1px solid rgba(0, 212, 255, 0.3);
        color: var(--neon-accent);
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        font-family: 'Fira Code', monospace;
        margin-bottom: 1rem;
    }

    .prog-hero-title {
        font-size: clamp(2.1rem, 4.5vw, 3.2rem);
        font-weight: 800;
        color: #ffffff;
        line-height: 1.18;
        margin-bottom: 0.85rem;
        letter-spacing: -0.02em;
    }

    .prog-hero-sub {
        font-size: 1.05rem;
        color: var(--text-muted);
        max-width: 780px;
        margin: 0 auto 1.5rem;
        line-height: 1.65;
    }

    /* GLASS CARDS */
    .prog-glass-card {
        background: var(--bg-card);
        border: 1px solid var(--border-glass);
        border-radius: 18px;
        padding: 1.5rem;
        backdrop-filter: blur(12px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
        margin-bottom: 2rem;
    }

    /* CONTENT SECTIONS */
    .prog-section-header {
        text-align: center;
        margin: 3.5rem 0 2rem;
    }
    .prog-section-tag {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--neon-accent);
        font-family: 'Fira Code', monospace;
        display: inline-block;
        margin-bottom: 0.5rem;
    }
    .prog-section-title {
        font-size: 1.85rem;
        font-weight: 700;
        color: #ffffff;
        margin: 0;
    }

    /* STEP CARDS */
    .prog-steps-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 1.25rem;
        margin-bottom: 2rem;
    }
    .prog-step-card {
        background: rgba(13, 18, 33, 0.7);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        padding: 1.5rem;
        position: relative;
        transition: all 0.25s ease;
    }
    .prog-step-card:hover {
        border-color: var(--neon-accent);
        transform: translateY(-3px);
    }
    .prog-step-num {
        font-size: 1.5rem;
        font-weight: 800;
        color: var(--neon-accent);
        font-family: 'Fira Code', monospace;
        margin-bottom: 0.5rem;
    }
    .prog-step-card h4 {
        color: #ffffff;
        font-size: 1.05rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    .prog-step-card p {
        color: var(--text-muted);
        font-size: 0.88rem;
        line-height: 1.55;
        margin: 0;
    }

    /* TECH SPECS TABLE */
    .prog-specs-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        background: rgba(8, 12, 24, 0.6);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        overflow: hidden;
    }
    .prog-specs-table tr:not(:last-child) td {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }
    .prog-specs-table td {
        padding: 0.85rem 1.25rem;
        font-size: 0.88rem;
    }
    .prog-specs-key {
        color: var(--neon-cyan);
        font-weight: 600;
        font-family: 'Fira Code', monospace;
        width: 32%;
    }
    .prog-specs-val {
        color: #e2e8f0;
    }

    /* CODE EXAMPLES */
    .prog-code-block {
        background: rgba(8, 12, 24, 0.95);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1.25rem;
        position: relative;
    }
    .prog-code-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }
    .prog-code-lang {
        font-size: 0.75rem;
        font-weight: 700;
        color: var(--neon-accent);
        font-family: 'Fira Code', monospace;
        text-transform: uppercase;
    }
    .prog-code-content {
        margin: 0;
        color: #e2e8f0;
        font-family: 'Fira Code', 'SF Mono', monospace;
        font-size: 0.84rem;
        line-height: 1.6;
        white-space: pre-wrap;
        word-break: break-word;
    }

    /* ERROR CARDS */
    .prog-error-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.25rem;
    }
    .prog-error-card {
        background: rgba(13, 18, 33, 0.7);
        border: 1px solid rgba(239, 68, 68, 0.25);
        border-radius: 14px;
        padding: 1.25rem;
    }
    .prog-error-title {
        color: #fca5a5;
        font-weight: 700;
        font-size: 0.95rem;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .prog-error-cause {
        color: var(--text-muted);
        font-size: 0.84rem;
        margin-bottom: 0.5rem;
    }
    .prog-error-solution {
        color: #a7f3d0;
        font-size: 0.84rem;
        background: rgba(16, 185, 129, 0.08);
        border-left: 3px solid #10b981;
        padding: 0.5rem 0.75rem;
        border-radius: 4px;
    }

    /* FAQ ACCORDION */
    .prog-faq-item {
        background: rgba(13, 18, 33, 0.7);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        margin-bottom: 0.85rem;
        overflow: hidden;
    }
    .prog-faq-question {
        padding: 1.15rem 1.25rem;
        font-weight: 600;
        color: #ffffff;
        font-size: 0.95rem;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        user-select: none;
    }
    .prog-faq-question:hover {
        color: var(--neon-accent);
    }
    .prog-faq-answer {
        padding: 0 1.25rem 1.15rem;
        color: var(--text-muted);
        font-size: 0.88rem;
        line-height: 1.6;
    }

    /* RELATED UTILITIES PILLS */
    .prog-related-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: center;
        margin-top: 1.5rem;
    }
    .prog-related-pill {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 0.5rem 1rem;
        border-radius: 24px;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: #ffffff;
        text-decoration: none;
        font-size: 0.82rem;
        font-family: 'Fira Code', monospace;
        transition: all 0.25s ease;
    }
    .prog-related-pill:hover {
        background: rgba(0, 212, 255, 0.1);
        border-color: var(--neon-accent);
        color: var(--neon-accent);
        transform: translateY(-2px);
    }

    /* COPY BUTTON */
    .prog-btn-copy {
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: var(--text-muted);
        padding: 0.25rem 0.65rem;
        border-radius: 6px;
        font-size: 0.75rem;
        font-family: 'Fira Code', monospace;
        cursor: pointer;
        transition: all 0.2s;
    }
    .prog-btn-copy:hover {
        color: var(--neon-accent);
        border-color: var(--neon-accent);
    }

    /* TOAST */
    .prog-toast-container {
        position: fixed;
        bottom: 2rem;
        right: 2rem;
        z-index: 9999;
    }
    .prog-toast {
        background: #0f172a;
        border: 1px solid var(--neon-accent);
        border-left: 4px solid var(--neon-accent);
        color: #ffffff;
        padding: 0.85rem 1.25rem;
        border-radius: 10px;
        font-size: 0.85rem;
        font-family: 'Fira Code', monospace;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
    }
</style>

<div class="saas-prog-wrapper">
    <div class="prog-bg-grid"></div>
    <div class="prog-ambient-glow"></div>

    <div class="prog-container">
        
        <!-- BREADCRUMBS -->
        <nav class="prog-breadcrumb" aria-label="Breadcrumb">
            @foreach($breadcrumbs as $name => $url)
                @if(!$loop->last)
                    <a href="{{ $url }}">{{ $name }}</a>
                    <span class="prog-breadcrumb-sep">/</span>
                @else
                    <span class="prog-breadcrumb-active">{{ $name }}</span>
                @endif
            @endforeach
        </nav>

        <!-- TOP ADVERTISEMENT (LEADERBOARD) -->
        <x-ads.leaderboard class="mb-4" />

        <!-- HERO HEADER -->
        <div class="prog-hero-box">
            <div class="prog-hero-badge">
                <i class="{{ $tool['hero_icon'] }} me-1"></i> {{ $tool['hero_badge'] }}
            </div>
            <h1 class="prog-hero-title">
                {{ $tool['h1'] }}
            </h1>
            <p class="prog-hero-sub">
                {{ $tool['intro'] }}
            </p>
        </div>

        <!-- INTERACTIVE TOOL WORKSPACE -->
        <div class="prog-workspace-section">
            @include('tools.programmatic.partials.' . $tool['tool_type'], ['tool' => $tool])
        </div>

        <!-- POST-TOOL ADVERTISEMENT (MEDIUM RECTANGLE) -->
        <x-ads.rectangle class="my-5" />

        <!-- HOW IT WORKS -->
        @if(!empty($tool['how_it_works']))
        <div class="prog-section-header">
            <span class="prog-section-tag">STEP-BY-STEP WORKFLOW</span>
            <h2 class="prog-section-title">How It Works</h2>
        </div>
        <div class="prog-steps-grid">
            @foreach($tool['how_it_works'] as $step)
            <div class="prog-step-card">
                <div class="prog-step-num">{{ $step['step'] }}</div>
                <h4>{{ $step['title'] }}</h4>
                <p>{{ $step['description'] }}</p>
            </div>
            @endforeach
        </div>
        @endif

        <!-- IN-CONTENT ADVERTISEMENT (RESPONSIVE) -->
        <x-ads.responsive class="my-5" />

        <!-- TECHNICAL SPECIFICATIONS -->
        @if(!empty($tool['tech_specs']))
        <div class="prog-section-header">
            <span class="prog-section-tag">ENGINEERING STANDARDS</span>
            <h2 class="prog-section-title">Technical Specifications</h2>
        </div>
        <div class="prog-glass-card p-0">
            <table class="prog-specs-table">
                <tbody>
                    @foreach($tool['tech_specs'] as $key => $val)
                    <tr>
                        <td class="prog-specs-key">{{ $key }}</td>
                        <td class="prog-specs-val">{{ $val }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- USAGE EXAMPLES -->
        @if(!empty($tool['usage_examples']))
        <div class="prog-section-header">
            <span class="prog-section-tag">CODE INTEGRATION</span>
            <h2 class="prog-section-title">Practical Code Examples</h2>
        </div>
        @foreach($tool['usage_examples'] as $lang => $code)
        <div class="prog-code-block">
            <div class="prog-code-header">
                <span class="prog-code-lang">{{ $lang }}</span>
                <button type="button" class="prog-btn-copy" onclick="copySnippet(this)">
                    <i class="fas fa-copy me-1"></i> Copy Code
                </button>
            </div>
            <pre class="prog-code-content"><code>{{ $code }}</code></pre>
        </div>
        @endforeach
        @endif

        <!-- COMMON PITFALLS & ERRORS -->
        @if(!empty($tool['common_errors']))
        <div class="prog-section-header">
            <span class="prog-section-tag">TROUBLESHOOTING</span>
            <h2 class="prog-section-title">Common Errors & Solutions</h2>
        </div>
        <div class="prog-error-grid mb-4">
            @foreach($tool['common_errors'] as $item)
            <div class="prog-error-card">
                <div class="prog-error-title">
                    <i class="fas fa-triangle-exclamation"></i> {{ $item['error'] }}
                </div>
                <div class="prog-error-cause">
                    <strong>Cause:</strong> {{ $item['cause'] }}
                </div>
                <div class="prog-error-solution">
                    <strong>Fix:</strong> {{ $item['solution'] }}
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- SECURITY & PRIVACY CONSIDERATIONS -->
        @if(!empty($tool['security_considerations']))
        <div class="prog-section-header">
            <span class="prog-section-tag">CLIENT PRIVACY</span>
            <h2 class="prog-section-title">Security & Data Privacy</h2>
        </div>
        <div class="prog-glass-card">
            <ul style="list-style: none; padding: 0; margin: 0;">
                @foreach($tool['security_considerations'] as $sec)
                <li style="margin-bottom: 0.85rem; display: flex; gap: 10px; align-items: flex-start;">
                    <i class="fas fa-shield-check" style="color: var(--neon-accent); margin-top: 3px;"></i>
                    <span style="color: #cbd5e1; font-size: 0.9rem; line-height: 1.55;">{{ $sec }}</span>
                </li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- FREQUENTLY ASKED QUESTIONS -->
        @if(!empty($tool['faqs']))
        <div class="prog-section-header">
            <span class="prog-section-tag">KNOWLEDGE BASE</span>
            <h2 class="prog-section-title">Frequently Asked Questions</h2>
        </div>
        <div class="prog-faq-list">
            @foreach($tool['faqs'] as $q => $a)
            <div class="prog-faq-item">
                <div class="prog-faq-question" onclick="toggleFaq(this)">
                    <span>{{ $q }}</span>
                    <i class="fas fa-chevron-down text-muted"></i>
                </div>
                <div class="prog-faq-answer">
                    {{ $a }}
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <!-- RELATED UTILITIES & INTERNAL LINKS -->
        <div class="prog-section-header mt-5">
            <span class="prog-section-tag">DEVELOPER ECOSYSTEM</span>
            <h2 class="prog-section-title">Related Developer Utilities</h2>
        </div>
        <div class="prog-related-grid">
            <a href="{{ route($tool['parent_route']) }}" class="prog-related-pill" style="border-color: var(--neon-accent);">
                <i class="fas fa-arrow-left me-1"></i> Parent Suite: {{ $tool['parent_title'] }}
            </a>
            @foreach($tool['related_tools'] as $relSlug)
                @php
                    $relProg = config("programmatic_tools.{$relSlug}");
                    $relCore = config("tools.{$relSlug}");
                    $relTitle = $relProg['name'] ?? ($relCore['name'] ?? null);
                    $relRoute = $relProg['route_name'] ?? ($relCore['route_name'] ?? null);
                @endphp
                @if($relTitle && $relRoute && \Illuminate\Support\Facades\Route::has($relRoute))
                <a href="{{ route($relRoute) }}" class="prog-related-pill">
                    <i class="fas fa-terminal"></i> {{ $relTitle }}
                </a>
                @endif
            @endforeach
        </div>

    </div>
</div>

<div class="prog-toast-container" id="progToastContainer"></div>

@endsection

@section('scripts')
<script>
    function showGlobalToast(msg) {
        const container = document.getElementById('progToastContainer');
        if (!container) return;
        const toast = document.createElement('div');
        toast.className = 'prog-toast';
        toast.innerHTML = `<i class="fas fa-check-circle me-1" style="color:var(--neon-accent);"></i> ${msg}`;
        container.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.3s';
            setTimeout(() => toast.remove(), 300);
        }, 2500);
    }

    function copySnippet(btn) {
        const block = btn.closest('.prog-code-block');
        const code = block.querySelector('.prog-code-content code').innerText;
        navigator.clipboard.writeText(code).then(() => {
            const original = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check me-1"></i> Copied!';
            setTimeout(() => { btn.innerHTML = original; }, 2000);
            showGlobalToast('Code snippet copied!');
        });
    }

    function toggleFaq(btn) {
        const answer = btn.nextElementSibling;
        const icon = btn.querySelector('.fa-chevron-down, .fa-chevron-up');
        if (answer.style.display === 'none') {
            answer.style.display = 'block';
            if (icon) { icon.classList.replace('fa-chevron-down', 'fa-chevron-up'); }
        } else {
            answer.style.display = 'none';
            if (icon) { icon.classList.replace('fa-chevron-up', 'fa-chevron-down'); }
        }
    }
</script>
@yield('tool_scripts')
@endsection
