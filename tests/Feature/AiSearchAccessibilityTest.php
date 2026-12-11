<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiSearchAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_llms_txt_exists_and_contains_valid_canonical_urls(): void
    {
        $path = public_path('llms.txt');
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $this->assertIsString($content);
        $this->assertStringContainsString('# CypherLab', $content);
        $this->assertStringContainsString('> CypherLab (https://cypherlab.in)', $content);

        preg_match_all('/https:\/\/cypherlab\.in([^\s\)\]]*)/', $content, $matches);
        $paths = array_values(array_unique($matches[1] ?? []));
        $this->assertNotEmpty($paths, 'llms.txt must contain canonical cypherlab.in URLs');

        foreach ($paths as $uriPath) {
            $normalized = $uriPath === '' ? '/' : $uriPath;
            $this->assertSame(strtolower($normalized), $normalized, "URL path {$normalized} must be lowercase");

            if ($normalized !== '/') {
                $this->assertStringEndsNotWith('/', $normalized, "URL path {$normalized} must not have a trailing slash");
            }

            // Blog article slugs are database-backed in production; test all non-article routes directly.
            if (str_starts_with($normalized, '/blog/')) {
                $this->assertMatchesRegularExpression('/^\/blog\/[a-z0-9-]+$/', $normalized);
                continue;
            }

            $response = $this->get($normalized);
            $response->assertStatus(200);
        }
    }

    public function test_robots_txt_preserves_exclusions_and_search_vs_training_policy(): void
    {
        $path = public_path('robots.txt');
        $this->assertFileExists($path);

        $content = file_get_contents($path);
        $this->assertIsString($content);

        $requiredDisallows = [
            'Disallow: /admin/',
            'Disallow: /dashboard',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /registerUser',
            'Disallow: /verify/',
            'Disallow: /verify-otp',
            'Disallow: /edit-profile',
            'Disallow: /update-profile',
            'Disallow: /delete-account',
            'Disallow: /logout',
            'Disallow: /check-email',
            'Disallow: /resend-otp',
            'Disallow: /storage/*.key',
            'Disallow: /ocr/upload',
            'Disallow: /ocr/process',
            'Disallow: /pdf-split/process',
            'Disallow: /pdf-split/upload',
            'Disallow: /pdf-split/download-zip',
            'Disallow: /pdf-compress/download',
            'Disallow: /pdf-compress/upload',
            'Disallow: /cdn-cgi/l/email-protection',
        ];

        foreach ($requiredDisallows as $directive) {
            $this->assertStringContainsString($directive, $content, "Missing required directive: {$directive}");
        }

        $this->assertStringContainsString('Allow: /assets/', $content);
        $this->assertStringContainsString('Allow: /uploads/', $content);
        $this->assertStringContainsString('Allow: /build/', $content);
        $this->assertStringContainsString('Sitemap: https://cypherlab.in/sitemap.xml', $content);

        // Must not disallow public discovery paths
        $this->assertDoesNotMatchRegularExpression('/^Disallow:\s*\/\s*$/m', $content);
        $this->assertDoesNotMatchRegularExpression('/^Disallow:\s*\/(blog|tools|pdf-tools|llms\.txt)/m', $content);

        // Must not blindly unblock training crawlers via User-agent Allow rules
        $this->assertDoesNotMatchRegularExpression('/User-agent:\s*(GPTBot|ClaudeBot|Google-Extended)\s*\n\s*Allow:\s*\//i', $content);
    }

    public function test_public_pages_are_server_rendered_with_canonical_and_no_noindex(): void
    {
        $publicPaths = [
            '/',
            '/blog',
            '/tools/qr-generator',
            '/tools/base64-image-encoder',
            '/pdf-tools',
            '/about',
            '/editorial-policy',
            '/privacy-policy',
            '/terms',
            '/contact',
        ];

        foreach ($publicPaths as $uriPath) {
            $response = $this->get($uriPath);
            $response->assertStatus(200);

            $html = $response->getContent();
            $this->assertIsString($html);
            $this->assertStringContainsString('<link rel="canonical"', $html, "Missing canonical tag on {$uriPath}");
            $this->assertDoesNotMatchRegularExpression('/<meta[^>]+name=["\']robots["\'][^>]+noindex/i', $html, "Unexpected noindex on {$uriPath}");
            $this->assertMatchesRegularExpression('/<h1\b[^>]*>.*?<\/h1>/is', $html, "Missing server-rendered H1 on {$uriPath}");
        }
    }
}
