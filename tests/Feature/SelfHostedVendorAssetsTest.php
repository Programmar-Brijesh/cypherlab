<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfHostedVendorAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_hosted_vendor_files_exist_and_have_no_missing_sourcemaps(): void
    {
        $files = [
            'assets/vendor/fontawesome/css/all.min.css',
            'assets/vendor/fontawesome/webfonts/fa-solid-900.woff2',
            'assets/vendor/fontawesome/webfonts/fa-solid-900.ttf',
            'assets/vendor/fontawesome/webfonts/fa-regular-400.woff2',
            'assets/vendor/fontawesome/webfonts/fa-regular-400.ttf',
            'assets/vendor/fontawesome/webfonts/fa-brands-400.woff2',
            'assets/vendor/fontawesome/webfonts/fa-brands-400.ttf',
            'assets/vendor/fontawesome/webfonts/fa-v4compatibility.woff2',
            'assets/vendor/fontawesome/webfonts/fa-v4compatibility.ttf',
            'assets/vendor/jquery/jquery-3.6.0.min.js',
            'assets/vendor/splitjs/split.min.js',
            'assets/vendor/qrcodejs/qrcode.min.js',
            'assets/vendor/fonts/fonts.css',
        ];

        foreach ($files as $rel) {
            $full = public_path($rel);
            $this->assertFileExists($full);
            $this->assertGreaterThan(0, filesize($full));
            if (str_ends_with($rel, '.css') || str_ends_with($rel, '.js')) {
                $this->assertStringNotContainsString('sourceMappingURL', (string) file_get_contents($full), "Found sourceMappingURL in {$rel}");
            }
        }
    }

    public function test_relative_font_urls_resolve_on_disk(): void
    {
        $faCss = (string) file_get_contents(public_path('assets/vendor/fontawesome/css/all.min.css'));
        preg_match_all('/url\(([^)]+)\)/', $faCss, $faMatches);
        $this->assertNotEmpty($faMatches[1]);
        foreach (array_unique($faMatches[1]) as $relUrl) {
            $resolved = realpath(public_path('assets/vendor/fontawesome/css/' . trim($relUrl, '\'"')));
            $this->assertNotFalse($resolved, "Broken Font Awesome font URL: {$relUrl}");
        }

        $fontsCss = (string) file_get_contents(public_path('assets/vendor/fonts/fonts.css'));
        preg_match_all('/url\(([^)]+)\)/', $fontsCss, $fontMatches);
        $this->assertNotEmpty($fontMatches[1]);
        foreach (array_unique($fontMatches[1]) as $relUrl) {
            $resolved = realpath(public_path('assets/vendor/fonts/' . trim($relUrl, '\'"')));
            $this->assertNotFalse($resolved, "Broken local Google Font URL: {$relUrl}");
        }
    }

    public function test_public_pages_do_not_request_static_cdn_hosts(): void
    {
        $pages = ['/', '/tools/qr-generator', '/tools/uri-envoy', '/registerUser'];
        $bannedCdnHosts = [
            'cdnjs.cloudflare.com',
            'cdn.jsdelivr.net',
            'code.jquery.com',
            'fonts.googleapis.com',
            'fonts.gstatic.com',
        ];

        foreach ($pages as $page) {
            $response = $this->get($page);
            $response->assertStatus(200);
            $html = $response->getContent();

            foreach ($bannedCdnHosts as $host) {
                $this->assertStringNotContainsString($host, $html, "Unexpected CDN host {$host} found on {$page}");
            }
        }
    }
}
