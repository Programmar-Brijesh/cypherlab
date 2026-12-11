<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class Phase1SeoFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_og_default_image_exists_with_correct_dimensions(): void
    {
        $path = public_path('assets/images/og-default.png');
        $this->assertFileExists($path);

        $info = getimagesize($path);
        $this->assertIsArray($info);
        $this->assertSame(1200, $info[0], 'OG image width must be 1200px');
        $this->assertSame(630, $info[1], 'OG image height must be 630px');
        $this->assertSame(IMAGETYPE_PNG, $info[2], 'OG image must be a valid PNG');
    }

    public function test_pages_without_visible_faqs_do_not_emit_faq_schema(): void
    {
        $urlsWithoutVisibleFaqs = [
            '/tools/image-compressor',
            '/tools/json-alchemist',
            '/tools/password-generator',
            '/tools/base64-vanguard',
            '/tools/case-alchemy',
            '/tools/chromatic-studio',
            '/tools/uri-envoy',
            '/pdf-compress',
            '/pdf-to-word',
            '/pdf-watermark',
        ];

        foreach ($urlsWithoutVisibleFaqs as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $response->assertDontSee('"@type": "FAQPage"', false);
        }
    }

    public function test_pages_with_visible_faqs_emit_matching_faq_schema(): void
    {
        $urlsWithVisibleFaqs = [
            '/tools/qr-generator' => 'Is this QR Code Generator free?',
            '/pdf-tools' => 'Are these PDF tools free?',
            '/pdf-merge' => 'Can I reorder PDF files before merging?',
            '/pdf-split' => 'How do I extract a single page from a PDF?',
            '/word-to-pdf' => 'Are DOC and DOCX files supported?',
            '/image-to-pdf' => 'Can I combine multiple photos into one PDF?',
            '/pdf-ocr' => 'How accurate is the OCR extraction?',
            '/tools/base64-image-encoder' => 'What is a Base64 image data URI?',
            '/tools/base64-decoder-utf8' => 'Why does standard JavaScript atob() fail on Unicode?',
            '/tools/url-safe-base64' => 'What is the difference between Base64 and Base64URL?',
            '/tools/json-to-typescript-interface' => 'How does this tool handle nested JSON objects?',
            '/tools/json-validator-rfc8259' => 'What is RFC 8259?',
            '/tools/json-escape-string' => 'Why do JSON strings require character escaping?',
        ];

        foreach ($urlsWithVisibleFaqs as $url => $sampleQuestion) {
            $response = $this->get($url);
            $response->assertStatus(200);
            $response->assertSee('"@type": "FAQPage"', false);
            $response->assertSee($sampleQuestion, false);
        }
    }

    public function test_http_redirects_to_https_preserving_query_string(): void
    {
        $response = $this->get('http://cypherlab.in/tools/qr-generator?text=hello&size=300');

        $response->assertStatus(301);
        $response->assertRedirect('https://cypherlab.in/tools/qr-generator?text=hello&size=300');
    }

    public function test_www_redirects_to_non_www_https_preserving_query_string(): void
    {
        $response = $this->get('https://www.cypherlab.in/tools/json-alchemist?mode=format&indent=2');

        $response->assertStatus(301);
        $response->assertRedirect('https://cypherlab.in/tools/json-alchemist?mode=format&indent=2');
    }

    public function test_http_www_redirects_in_single_hop_to_canonical_https_non_www(): void
    {
        $response = $this->get('http://www.cypherlab.in/pdf-merge?ref=campaign');

        $response->assertStatus(301);
        $response->assertRedirect('https://cypherlab.in/pdf-merge?ref=campaign');
    }

    public function test_canonical_https_non_www_does_not_loop(): void
    {
        $response = $this->get('https://cypherlab.in/tools/qr-generator');

        $response->assertStatus(200);
    }

    public function test_cloudflare_proxy_https_headers_prevent_redirect_loops(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
        ])->get('http://cypherlab.in/tools/qr-generator');

        $response->assertStatus(200);

        $cfResponse = $this->withHeaders([
            'CF-Visitor' => '{"scheme":"https"}',
        ])->get('http://cypherlab.in/tools/qr-generator');

        $cfResponse->assertStatus(200);
    }

    public function test_production_environment_blocks_evil_host_and_x_forwarded_host_spoofing(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';
        Config::set('app.url', 'https://cypherlab.in');

        try {
            // 1. Direct evil Host header over HTTP must redirect strictly to canonical cypherlab.in
            $evilHostHttp = $this->get('http://evil.com/tools/qr-generator?q=1');
            $evilHostHttp->assertStatus(301);
            $evilHostHttp->assertRedirect('https://cypherlab.in/tools/qr-generator?q=1');

            // 2. Direct evil Host header over HTTPS must also redirect strictly to cypherlab.in
            $evilHostHttps = $this->get('https://evil.com/tools/qr-generator?q=2');
            $evilHostHttps->assertStatus(301);
            $evilHostHttps->assertRedirect('https://cypherlab.in/tools/qr-generator?q=2');

            // 3. X-Forwarded-Host: evil.com must be ignored (never poison Location or canonical)
            $spoofedRedirect = $this->withHeaders([
                'X-Forwarded-Host' => 'evil.com',
            ])->get('http://www.cypherlab.in/tools/qr-generator?q=3');
            $spoofedRedirect->assertStatus(301);
            $spoofedRedirect->assertRedirect('https://cypherlab.in/tools/qr-generator?q=3');

            $spoofedCanonical = $this->withHeaders([
                'X-Forwarded-Host' => 'evil.com',
                'X-Forwarded-Proto' => 'https',
            ])->get('http://cypherlab.in/tools/qr-generator');
            $spoofedCanonical->assertStatus(200);
            $spoofedCanonical->assertDontSee('evil.com', false);

            // 4. POST requests to non-canonical host are not 301-redirected to GET
            $postResponse = $this->post('http://www.cypherlab.in/contact', []);
            $this->assertNotSame(301, $postResponse->getStatusCode());
            $this->assertNotSame(302, $postResponse->getStatusCode());
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
