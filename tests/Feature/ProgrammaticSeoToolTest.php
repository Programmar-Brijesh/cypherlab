<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgrammaticSeoToolTest extends TestCase
{
    use RefreshDatabase;

    protected array $programmaticSlugs = [
        'base64-image-encoder',
        'base64-decoder-utf8',
        'url-safe-base64',
        'json-to-typescript-interface',
        'json-validator-rfc8259',
        'json-escape-string',
    ];

    /**
     * 1. All six programmatic tool routes return HTTP 200.
     */
    public function test_all_six_programmatic_tool_routes_return_ok(): void
    {
        foreach ($this->programmaticSlugs as $slug) {
            $response = $this->get("/tools/{$slug}");
            $response->assertStatus(200);
        }
    }

    /**
     * 2. Correct landing page is rendered with its unique H1, SEO title, and meta description.
     */
    public function test_unique_metadata_and_h1_present_on_each_page(): void
    {
        $titlesSeen = [];
        $descriptionsSeen = [];
        $canonicalsSeen = [];

        foreach ($this->programmaticSlugs as $slug) {
            $config = config("programmatic_tools.{$slug}");
            $this->assertNotNull($config, "Configuration for {$slug} must exist");

            $response = $this->get("/tools/{$slug}");
            $response->assertStatus(200);

            // Assert H1 is rendered
            $response->assertSee(e($config['h1']), false);

            // Assert Title is unique and rendered
            $expectedTitle = $config['seo_title'];
            $response->assertSee(e($expectedTitle), false);
            $this->assertFalse(in_array($expectedTitle, $titlesSeen), "Duplicate title detected for {$slug}");
            $titlesSeen[] = $expectedTitle;

            // Assert Meta description is unique and rendered
            $expectedDesc = $config['meta_description'];
            $response->assertSee(e($expectedDesc), false);
            $this->assertFalse(in_array($expectedDesc, $descriptionsSeen), "Duplicate meta description for {$slug}");
            $descriptionsSeen[] = $expectedDesc;

            // Assert Self-referencing canonical URL
            $expectedCanonical = route('tools.' . $slug);
            $response->assertSee('<link rel="canonical" href="' . e($expectedCanonical) . '">', false);
            $this->assertFalse(in_array($expectedCanonical, $canonicalsSeen), "Duplicate canonical URL for {$slug}");
            $canonicalsSeen[] = $expectedCanonical;
        }
    }

    /**
     * 3. Valid JSON-LD Structured Data (SoftwareApplication, BreadcrumbList, FAQPage).
     */
    public function test_structured_data_schemas_rendered(): void
    {
        foreach ($this->programmaticSlugs as $slug) {
            $response = $this->get("/tools/{$slug}");
            $response->assertStatus(200);

            // SoftwareApplication Schema
            $response->assertSee('"@type": "SoftwareApplication"', false);

            // BreadcrumbList Schema
            $response->assertSee('"@type": "BreadcrumbList"', false);

            // FAQPage Schema when FAQs exist
            $config = config("programmatic_tools.{$slug}");
            if (!empty($config['faqs'])) {
                $response->assertSee('"@type": "FAQPage"', false);
                foreach (array_keys($config['faqs']) as $question) {
                    $response->assertSee(e($question), false);
                }
            }
        }
    }

    /**
     * 4. Internal links to parent utility and related tools exist.
     */
    public function test_internal_navigation_links_to_parent_and_related_pages(): void
    {
        foreach ($this->programmaticSlugs as $slug) {
            $config = config("programmatic_tools.{$slug}");
            $response = $this->get("/tools/{$slug}");
            $response->assertStatus(200);

            // Link to parent utility
            $parentRoute = route($config['parent_route']);
            $response->assertSee('href="' . $parentRoute . '"', false);

            // Link to at least one related tool
            $relatedSlug = $config['related_tools'][0] ?? null;
            if ($relatedSlug) {
                $response->assertSee($relatedSlug, false);
            }
        }
    }

    /**
     * 5. Parent tools link to their specialized programmatic utilities.
     */
    public function test_parent_tools_link_to_specialized_utilities(): void
    {
        // Base64 Vanguard parent
        $b64Response = $this->get('/tools/base64-vanguard');
        $b64Response->assertStatus(200);
        $b64Response->assertSee(route('tools.base64-image-encoder'), false);
        $b64Response->assertSee(route('tools.base64-decoder-utf8'), false);
        $b64Response->assertSee(route('tools.url-safe-base64'), false);

        // JSON Alchemist parent
        $jsonResponse = $this->get('/tools/json-alchemist');
        $jsonResponse->assertStatus(200);
        $jsonResponse->assertSee(route('tools.json-to-typescript-interface'), false);
        $jsonResponse->assertSee(route('tools.json-validator-rfc8259'), false);
        $jsonResponse->assertSee(route('tools.json-escape-string'), false);
    }

    /**
     * 6. Sitemap contains all six new URLs without duplicates.
     */
    public function test_sitemap_contains_all_six_programmatic_tool_urls(): void
    {
        $response = $this->get('/sitemap.xml');
        $response->assertStatus(200);
        $content = $response->getContent();

        foreach ($this->programmaticSlugs as $slug) {
            $url = route('tools.' . $slug);
            $this->assertStringContainsString("<loc>{$url}</loc>", $content);

            // Ensure no duplicate occurrence in sitemap
            $occurrences = substr_count($content, "<loc>{$url}</loc>");
            $this->assertEquals(1, $occurrences, "URL {$url} appears {$occurrences} times in sitemap (must be 1)");
        }
    }

    /**
     * 7. Invalid tool routes return 404.
     */
    public function test_invalid_tool_routes_return_404(): void
    {
        $invalidSlugs = [
            'non-existent-utility',
            'base64-fake-hack',
            'json-compiler-c',
        ];

        foreach ($invalidSlugs as $invalid) {
            $response = $this->get("/tools/{$invalid}");
            $response->assertStatus(404);
        }
    }

    /**
     * 8. Existing standardized tool routes continue functioning properly.
     */
    public function test_existing_tools_continue_working(): void
    {
        $existing = [
            '/tools/qr-generator',
            '/tools/image-compressor',
            '/tools/json-alchemist',
            '/tools/password-generator',
            '/tools/base64-vanguard',
            '/tools/case-alchemy',
            '/tools/chromatic-studio',
            '/tools/uri-envoy',
        ];

        foreach ($existing as $path) {
            $response = $this->get($path);
            $response->assertStatus(200);
        }
    }

    /**
     * 9. Open Graph and Twitter Card metadata are rendered properly.
     */
    public function test_open_graph_and_twitter_metadata_rendered(): void
    {
        foreach ($this->programmaticSlugs as $slug) {
            $response = $this->get("/tools/{$slug}");
            $response->assertStatus(200);

            // Open Graph
            $response->assertSee('<meta property="og:site_name" content="CypherLab">', false);
            $response->assertSee('<meta property="og:type" content="website">', false);
            $response->assertSee('<meta property="og:url"', false);
            $response->assertSee('<meta property="og:title"', false);
            $response->assertSee('<meta property="og:description"', false);

            // Twitter Card
            $response->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
            $response->assertSee('<meta name="twitter:title"', false);
            $response->assertSee('<meta name="twitter:description"', false);
        }
    }

    /**
     * 10. Reusable content architecture sections are rendered for all landing pages.
     */
    public function test_reusable_content_sections_are_rendered(): void
    {
        foreach ($this->programmaticSlugs as $slug) {
            $response = $this->get("/tools/{$slug}");
            $response->assertStatus(200);

            // Section headers
            $response->assertSee('How It Works', false);
            $response->assertSee('Technical Specifications', false);
            $response->assertSee('Practical Code Examples', false);
            $response->assertSee('Common Errors & Solutions', false);
            $response->assertSee('Security & Data Privacy', false);
            $response->assertSee('Frequently Asked Questions', false);
            $response->assertSee('Related Developer Utilities', false);
        }
    }

    /**
     * 11. Functional client-side script logic definitions are present and correct.
     */
    public function test_interactive_tool_scripts_and_components_present(): void
    {
        // 1. Base64 Image Encoder
        $resImg = $this->get('/tools/base64-image-encoder');
        $resImg->assertStatus(200);
        $resImg->assertSee('imgDropzone', false);
        $resImg->assertSee('handleFileSelect', false);
        $resImg->assertSee('readAsDataURL', false);

        // 2. Base64 UTF-8 Decoder
        $resUtf8 = $this->get('/tools/base64-decoder-utf8');
        $resUtf8->assertStatus(200);
        $resUtf8->assertSee('decodeUtf8Base64', false);
        $resUtf8->assertSee('TextDecoder', false);
        $resUtf8->assertSee('TextEncoder', false);

        // 3. URL-Safe Base64
        $resUrl = $this->get('/tools/url-safe-base64');
        $resUrl->assertStatus(200);
        $resUrl->assertSee('encodeToUrlSafe', false);
        $resUrl->assertSee('decodeFromUrlSafe', false);
        $resUrl->assertSee('stripPaddingCheck', false);

        // 4. JSON to TypeScript Interface
        $resTs = $this->get('/tools/json-to-typescript-interface');
        $resTs->assertStatus(200);
        $resTs->assertSee('generateTypeScript', false);
        $resTs->assertSee('rootInterfaceName', false);
        $resTs->assertSee('exportStyle', false);

        // 5. JSON RFC 8259 Validator
        $resRfc = $this->get('/tools/json-validator-rfc8259');
        $resRfc->assertStatus(200);
        $resRfc->assertSee('validateRfc8259', false);
        $resRfc->assertSee('checkRfcViolations', false);

        // 6. JSON Escape String
        $resEsc = $this->get('/tools/json-escape-string');
        $resEsc->assertStatus(200);
        $resEsc->assertSee('handleEscapeString', false);
        $resEsc->assertSee('handleUnescapeString', false);
    }
}
