<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class P1ToolUrlStandardizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Canonical developer tool routes return HTTP 200.
     */
    public function test_all_standardized_tool_routes_return_ok(): void
    {
        $canonicalUrls = [
            '/tools/qr-generator',
            '/tools/image-compressor',
            '/tools/json-alchemist',
            '/tools/password-generator',
            '/tools/base64-vanguard',
            '/tools/case-alchemy',
            '/tools/chromatic-studio',
            '/tools/uri-envoy',
        ];

        foreach ($canonicalUrls as $url) {
            $response = $this->get($url);
            $response->assertStatus(200);
        }
    }

    /**
     * Root-level legacy tool URLs return HTTP 301 to the standardized /tools/{slug} URL.
     */
    public function test_root_level_legacy_tool_urls_redirect_301_to_tools_prefix(): void
    {
        $redirectMatrix = [
            '/image-compressor' => route('tools.image-compressor'),
            '/JSON-Alchemist' => route('tools.json-alchemist'),
            '/password-generator' => route('tools.password-generator'),
            '/Base64-Vanguard' => route('tools.base64-vanguard'),
            '/Case-Alchemy' => route('tools.case-alchemy'),
            '/Chromatic-Studio' => route('tools.chromatic-studio'),
            '/URI-Envoy' => route('tools.uri-envoy'),
        ];

        foreach ($redirectMatrix as $oldUrl => $expectedDestination) {
            $response = $this->get($oldUrl);
            $response->assertStatus(301);
            $response->assertRedirect($expectedDestination);
        }
    }

    /**
     * Mixed-case /tools/{Slug} URLs return HTTP 301 to lowercase /tools/{slug}.
     */
    public function test_mixed_case_tool_urls_redirect_301_to_lowercase_canonical(): void
    {
        $mixedCaseMatrix = [
            '/tools/JSON-Alchemist' => route('tools.json-alchemist'),
            '/tools/Base64-Vanguard' => route('tools.base64-vanguard'),
            '/tools/Case-Alchemy' => route('tools.case-alchemy'),
            '/tools/Chromatic-Studio' => route('tools.chromatic-studio'),
            '/tools/URI-Envoy' => route('tools.uri-envoy'),
        ];

        foreach ($mixedCaseMatrix as $oldUrl => $expectedDestination) {
            $response = $this->get($oldUrl);
            $response->assertStatus(301);
            $response->assertRedirect($expectedDestination);
        }
    }

    /**
     * Legacy tool redirects preserve query parameters.
     */
    public function test_tool_redirects_preserve_query_parameters(): void
    {
        $response = $this->get('/image-compressor?ref=devto&mode=lossless');
        $response->assertStatus(301);
        $this->assertStringContainsString('/tools/image-compressor', $response->headers->get('Location'));
        $this->assertStringContainsString('ref=devto', $response->headers->get('Location'));
        $this->assertStringContainsString('mode=lossless', $response->headers->get('Location'));

        $responseCase = $this->get('/tools/Base64-Vanguard?input=hello+world');
        $responseCase->assertStatus(301);
        $this->assertStringContainsString('/tools/base64-vanguard', $responseCase->headers->get('Location'));
        $this->assertStringContainsString('input=hello+world', $responseCase->headers->get('Location'));
    }

    /**
     * Sitemap contains standardized /tools/{slug} URLs and zero old root or mixed-case URLs.
     */
    public function test_sitemap_outputs_standardized_tool_urls_only(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $content = $response->getContent();

        $expectedUrls = [
            'tools/qr-generator',
            'tools/image-compressor',
            'tools/json-alchemist',
            'tools/password-generator',
            'tools/base64-vanguard',
            'tools/case-alchemy',
            'tools/chromatic-studio',
            'tools/uri-envoy',
        ];

        foreach ($expectedUrls as $partialUrl) {
            $this->assertStringContainsString($partialUrl, $content, "Sitemap should contain {$partialUrl}");
        }

        $forbiddenUrls = [
            '<loc>https://cypherlab.in/image-compressor</loc>',
            '<loc>https://cypherlab.in/JSON-Alchemist</loc>',
            '<loc>https://cypherlab.in/Base64-Vanguard</loc>',
            '<loc>https://cypherlab.in/Case-Alchemy</loc>',
            '<loc>https://cypherlab.in/Chromatic-Studio</loc>',
            '<loc>https://cypherlab.in/URI-Envoy</loc>',
            '<loc>https://cypherlab.in/tools/JSON-Alchemist</loc>',
            '<loc>https://cypherlab.in/tools/Base64-Vanguard</loc>',
            '<loc>https://cypherlab.in/tools/Case-Alchemy</loc>',
            '<loc>https://cypherlab.in/tools/Chromatic-Studio</loc>',
            '<loc>https://cypherlab.in/tools/URI-Envoy</loc>',
        ];

        foreach ($forbiddenUrls as $forbiddenUrl) {
            $this->assertStringNotContainsString($forbiddenUrl, $content, "Sitemap must not contain legacy URL {$forbiddenUrl}");
        }
    }

    /**
     * PDF tool routes remain untouched and return HTTP 200.
     */
    public function test_pdf_tool_routes_remain_functional(): void
    {
        $response = $this->get('/pdf-tools');
        $response->assertStatus(200);

        $responseMerge = $this->get('/pdf-merge');
        $responseMerge->assertStatus(200);
    }
}
