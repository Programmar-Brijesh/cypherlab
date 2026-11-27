<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchIntentToolSeoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * All 23 distinct public tool URLs on CypherLab.
     */
    protected array $allTools = [
        // 8 Parent Developer Tools
        [
            'url' => '/tools/qr-generator',
            'expected_h1' => 'QR Code Generator',
            'expected_title_part' => 'Free Online QR Code Generator',
            'canonical' => 'https://cypherlab.in/tools/qr-generator',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/image-compressor',
            'expected_h1' => 'Image Compressor',
            'expected_title_part' => 'Free Online Image Compressor',
            'canonical' => 'https://cypherlab.in/tools/image-compressor',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/json-alchemist',
            'expected_h1' => 'JSON Formatter & Validator',
            'expected_title_part' => 'Free Online JSON Formatter',
            'canonical' => 'https://cypherlab.in/tools/json-alchemist',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/password-generator',
            'expected_h1' => 'Random Password Generator',
            'expected_title_part' => 'Free Secure Random Password Generator',
            'canonical' => 'https://cypherlab.in/tools/password-generator',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/base64-vanguard',
            'expected_h1' => 'Base64 Encoder & Decoder',
            'expected_title_part' => 'Free Online Base64 Encoder & Decoder',
            'canonical' => 'https://cypherlab.in/tools/base64-vanguard',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/case-alchemy',
            'expected_h1' => 'Text Case Converter',
            'expected_title_part' => 'Free Online Text Case Converter',
            'canonical' => 'https://cypherlab.in/tools/case-alchemy',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/chromatic-studio',
            'expected_h1' => 'Color Picker & CSS Palette Studio',
            'expected_title_part' => 'Free HTML Color Picker & CSS Palette Studio',
            'canonical' => 'https://cypherlab.in/tools/chromatic-studio',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/uri-envoy',
            'expected_h1' => 'URL Encoder & Decoder',
            'expected_title_part' => 'Free Online URL Encoder & Decoder',
            'canonical' => 'https://cypherlab.in/tools/uri-envoy',
            'schema_type' => 'SoftwareApplication',
        ],

        // 9 PDF Tools
        [
            'url' => '/pdf-tools',
            'expected_h1' => 'PDF Tools Hub',
            'expected_title_part' => 'Free Online PDF Tools Hub',
            'canonical' => 'https://cypherlab.in/pdf-tools',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/pdf-merge',
            'expected_h1' => 'PDF Merger',
            'expected_title_part' => 'Free Online PDF Merger',
            'canonical' => 'https://cypherlab.in/pdf-merge',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/pdf-split',
            'expected_h1' => 'PDF Splitter',
            'expected_title_part' => 'Free Online PDF Splitter',
            'canonical' => 'https://cypherlab.in/pdf-split',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/pdf-compress',
            'expected_h1' => 'PDF Compressor',
            'expected_title_part' => 'Free Online PDF Compressor',
            'canonical' => 'https://cypherlab.in/pdf-compress',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/pdf-to-word',
            'expected_h1' => 'PDF to Word Converter',
            'expected_title_part' => 'Free Online PDF to Word Converter',
            'canonical' => 'https://cypherlab.in/pdf-to-word',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/word-to-pdf',
            'expected_h1' => 'Word to PDF Converter',
            'expected_title_part' => 'Free Online Word to PDF Converter',
            'canonical' => 'https://cypherlab.in/word-to-pdf',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/image-to-pdf',
            'expected_h1' => 'Image to PDF Converter',
            'expected_title_part' => 'Free Online Image to PDF Converter',
            'canonical' => 'https://cypherlab.in/image-to-pdf',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/pdf-ocr',
            'expected_h1' => 'PDF OCR Reader',
            'expected_title_part' => 'Free Online PDF OCR Reader',
            'canonical' => 'https://cypherlab.in/pdf-ocr',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/pdf-watermark',
            'expected_h1' => 'PDF Watermark Generator',
            'expected_title_part' => 'Free Online PDF Watermark Generator',
            'canonical' => 'https://cypherlab.in/pdf-watermark',
            'schema_type' => 'SoftwareApplication',
        ],

        // 6 Programmatic Tools
        [
            'url' => '/tools/base64-image-encoder',
            'expected_h1' => 'Base64 Image Encoder',
            'expected_title_part' => 'Base64 Image Encoder',
            'canonical' => 'https://cypherlab.in/tools/base64-image-encoder',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/base64-decoder-utf8',
            'expected_h1' => 'Base64 to UTF-8 Decoder',
            'expected_title_part' => 'Base64 to UTF-8 Decoder',
            'canonical' => 'https://cypherlab.in/tools/base64-decoder-utf8',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/url-safe-base64',
            'expected_h1' => 'URL-Safe Base64',
            'expected_title_part' => 'URL-Safe Base64',
            'canonical' => 'https://cypherlab.in/tools/url-safe-base64',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/json-to-typescript-interface',
            'expected_h1' => 'JSON to TypeScript',
            'expected_title_part' => 'JSON to TypeScript',
            'canonical' => 'https://cypherlab.in/tools/json-to-typescript-interface',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/json-validator-rfc8259',
            'expected_h1' => 'RFC 8259 JSON',
            'expected_title_part' => 'RFC 8259 JSON Validator',
            'canonical' => 'https://cypherlab.in/tools/json-validator-rfc8259',
            'schema_type' => 'SoftwareApplication',
        ],
        [
            'url' => '/tools/json-escape-string',
            'expected_h1' => 'JSON String Escape',
            'expected_title_part' => 'JSON String Escape',
            'canonical' => 'https://cypherlab.in/tools/json-escape-string',
            'schema_type' => 'SoftwareApplication',
        ],
    ];

    /**
     * 1. Verify all 23 tool routes return HTTP 200.
     */
    public function test_all_23_tools_return_http_200(): void
    {
        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $response->assertStatus(200, "Failed asserting that {$tool['url']} returns HTTP 200");
        }
    }

    /**
     * 2. Verify all 23 tool pages contain a search-intent H1 heading.
     */
    public function test_all_23_tools_have_search_intent_h1(): void
    {
        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $response->assertStatus(200);

            // Assert an <h1> tag exists and contains the expected search intent keyword
            $content = $response->getContent();
            $this->assertMatchesRegularExpression(
                '/<h1[^>]*>.*?'.preg_quote($tool['expected_h1'], '/').'.*?<\/h1>/si',
                $content,
                "Failed asserting that {$tool['url']} has <h1> containing '{$tool['expected_h1']}'"
            );
        }
    }

    /**
     * 3. Verify all 23 tool pages have unique SEO titles containing CypherLab and primary keywords.
     */
    public function test_all_23_tools_have_unique_search_intent_titles(): void
    {
        $titles = [];

        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $content = $response->getContent();

            preg_match('/<title>(.*?)<\/title>/si', $content, $matches);
            $this->assertNotEmpty($matches, "No <title> found on {$tool['url']}");

            $title = html_entity_decode(trim($matches[1]));
            $this->assertStringContainsString('CypherLab', $title, "Title on {$tool['url']} does not contain 'CypherLab'");
            $this->assertStringContainsString($tool['expected_title_part'], $title, "Title on {$tool['url']} does not contain '{$tool['expected_title_part']}'");

            // Ensure no duplicate titles across the 23 tools
            $this->assertNotContains($title, $titles, "Duplicate title found on {$tool['url']}: '{$title}'");
            $titles[$tool['url']] = $title;
        }

        $this->assertCount(23, $titles);
    }

    /**
     * 4. Verify all 23 tool pages have unique, meaningful meta descriptions.
     */
    public function test_all_23_tools_have_unique_meta_descriptions(): void
    {
        $descriptions = [];

        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $content = $response->getContent();

            preg_match('/<meta\s+name=["\']description["\']\s+content=["\'](.*?)["\']/si', $content, $matches);
            $this->assertNotEmpty($matches, "No meta description found on {$tool['url']}");

            $desc = trim($matches[1]);
            $this->assertGreaterThan(30, strlen($desc), "Meta description too short on {$tool['url']}");
            $this->assertNotContains($desc, $descriptions, "Duplicate meta description found on {$tool['url']}");
            $descriptions[$tool['url']] = $desc;
        }

        $this->assertCount(23, $descriptions);
    }

    /**
     * 5. Verify all 23 tool pages have self-referencing canonical URLs.
     */
    public function test_all_23_tools_have_canonical_urls(): void
    {
        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $content = $response->getContent();

            preg_match('/<link\s+rel=["\']canonical["\']\s+href=["\'](.*?)["\']/si', $content, $matches);
            $this->assertNotEmpty($matches, "No canonical URL found on {$tool['url']}");

            $canonical = trim($matches[1]);
            $expectedCanonical = url($tool['url']);
            $this->assertEquals($expectedCanonical, $canonical, "Mismatched canonical URL on {$tool['url']}");
        }
    }

    /**
     * 6. Verify all 23 tool pages render SoftwareApplication and BreadcrumbList schemas.
     */
    public function test_all_23_tools_render_structured_data_schemas(): void
    {
        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $response->assertSee('"@type": "SoftwareApplication"', false);
            $response->assertSee('"@type": "BreadcrumbList"', false);
        }
    }

    /**
     * 7. Verify no corrupt UTF-8 characters exist across any tool pages.
     */
    public function test_no_corrupted_utf8_characters_on_tool_pages(): void
    {
        foreach ($this->allTools as $tool) {
            $response = $this->get($tool['url']);
            $content = $response->getContent();

            $this->assertStringNotContainsString('â€“', $content, "Corrupted dash (â€“) detected on {$tool['url']}");
            $this->assertStringNotContainsString('CypherLabs', $content, "Misspelled brand 'CypherLabs' detected on {$tool['url']}");
        }
    }
}
