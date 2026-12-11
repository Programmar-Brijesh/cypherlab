<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class Phase3ALighthouseOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_accessibility_headings_and_controls(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $content = $response->getContent();

        // Sequential heading hierarchy: H1 -> H2 -> H3 (no H4 skip)
        $this->assertSame(1, preg_match_all('/<h1\b/i', $content));
        $response->assertSee('<h2 class="section-head-title">', false);
        $this->assertSame(3, preg_match_all('/<h2 class="section-head-title">/i', $content));
        $this->assertSame(0, preg_match_all('/<h4\b/i', $content));

        // No Font Awesome brands icon on homepage (prevents fa-brands-400.woff2 download)
        $this->assertSame(0, preg_match_all('/class="[^"]*\bfab\b[^"]*"/i', $content));

        // Accessible search input, semantic button filter pills & 44px mobile tap targets
        $response->assertSee('id="toolSearchInput" aria-label="Search developer utilities"', false);
        $response->assertSee('<button type="button" class="tool-pill active" aria-pressed="true"', false);
        $response->assertSee('min-height: 44px;', false);
        $response->assertSee('aria-hidden="true"', false);

        // Contrast token updated
        $response->assertSee('--text-muted: #94a3b8;', false);
        $response->assertDontSee('--text-muted: #64748b;', false);
    }

    public function test_layout_preserves_gtag_and_optimizes_assets(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Preserves existing gtag.js
        $response->assertSee('https://www.googletagmanager.com/gtag/js?id=G-95ZYXBPQF8', false);

        // Non-blocking local Font Awesome + versioned assets + deferred Bootstrap bundle
        $response->assertSee('media="print" onload="this.media=\'all\'"', false);

        $faCssUrl = \App\Services\AssetService::url('assets/vendor/fontawesome/css/all.min.css');
        $bootstrapCssUrl = \App\Services\AssetService::url('assets/css/bootstrap.min.css');
        $styleCssUrl = \App\Services\AssetService::url('assets/css/style.css');
        $bootstrapJsUrl = \App\Services\AssetService::url('assets/js/bootstrap.bundle.min.js');

        $this->assertStringContainsString('?v=', $faCssUrl);
        $this->assertStringContainsString('?v=', $bootstrapCssUrl);
        $this->assertStringContainsString('?v=', $styleCssUrl);
        $this->assertStringContainsString('?v=', $bootstrapJsUrl);

        $response->assertSee($faCssUrl, false);
        $response->assertSee($bootstrapCssUrl, false);
        $response->assertSee($styleCssUrl, false);
        $response->assertSee($bootstrapJsUrl . '" defer></script>', false);

        // Ensure HTML responses are never marked publicly cacheable
        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', $cacheControl);
    }

    public function test_bootstrap_assets_do_not_reference_missing_source_maps(): void
    {
        $js = file_get_contents(public_path('assets/js/bootstrap.bundle.min.js'));
        $css = file_get_contents(public_path('assets/css/bootstrap.min.css'));

        $this->assertStringNotContainsString('sourceMappingURL', (string) $js);
        $this->assertStringNotContainsString('sourceMappingURL', (string) $css);
    }

    public function test_security_headers_and_csp_report_only_attached_safely(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Must be Report-Only, never enforcing
        $this->assertNull($response->headers->get('Content-Security-Policy'));
        $csp = (string) $response->headers->get('Content-Security-Policy-Report-Only');
        $this->assertNotEmpty($csp);
        $this->assertStringNotContainsString("'unsafe-eval'", $csp);

        // Required verified origins & explicit frame-src
        $this->assertStringContainsString('https://www.googletagmanager.com', $csp);
        $this->assertStringContainsString('https://www.google-analytics.com', $csp);
        $this->assertStringContainsString('https://region1.google-analytics.com', $csp);
        $this->assertStringContainsString('https://cdnjs.cloudflare.com', $csp);
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $csp);
        $this->assertStringContainsString('https://code.jquery.com', $csp);
        $this->assertStringContainsString('https://pagead2.googlesyndication.com', $csp);
        $this->assertStringContainsString("frame-src 'self' https://googleads.g.doubleclick.net", $csp);

        // HSTS must not be emitted on local HTTP
        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_hsts_emitted_only_on_production_https_without_include_subdomains(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        Config::set('app.url', 'https://cypherlab.in');

        try {
            // Direct HTTPS
            $httpsResponse = $this->get('https://cypherlab.in/');
            $httpsResponse->assertStatus(200);
            $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000');
            $this->assertStringNotContainsString(
                'includeSubDomains',
                (string) $httpsResponse->headers->get('Strict-Transport-Security')
            );

            // Cloudflare CF-Visitor HTTPS
            $cfResponse = $this->withHeaders([
                'CF-Visitor' => '{"scheme":"https"}',
            ])->get('http://cypherlab.in/');
            $cfResponse->assertStatus(200);
            $cfResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
