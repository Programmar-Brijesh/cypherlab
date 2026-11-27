<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AdArchitectureTest extends TestCase
{
    /**
     * 1. Advertisements are disabled by default.
     */
    public function test_advertisements_are_disabled_by_default(): void
    {
        $this->assertFalse(config('ads.enabled'));
        $this->assertNull(config('ads.publisher_id'));
    }

    /**
     * 2. No external AdSense script tag is loaded when ads are disabled.
     */
    public function test_no_external_adsense_script_loads_when_disabled(): void
    {
        Config::set('ads.enabled', false);
        Config::set('ads.publisher_id', null);

        $response = $this->get('/tools/base64-vanguard');
        $response->assertStatus(200);
        $response->assertDontSee('pagead2.googlesyndication.com');
        $response->assertDontSee('adsbygoogle');
    }

    /**
     * 3. External AdSense script tag loads ONLY when ads are enabled AND publisher_id is present.
     */
    public function test_adsense_script_loads_when_enabled_with_publisher_id(): void
    {
        Config::set('ads.enabled', true);
        Config::set('ads.publisher_id', 'ca-pub-1234567890123456');

        $response = $this->get('/tools/base64-vanguard');
        $response->assertStatus(200);
        $response->assertSee('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1234567890123456', false);
    }

    /**
     * 4. Missing publisher ID does not load script even if ads.enabled is true.
     */
    public function test_missing_publisher_id_does_not_load_script(): void
    {
        Config::set('ads.enabled', true);
        Config::set('ads.publisher_id', null);

        $response = $this->get('/tools/base64-vanguard');
        $response->assertStatus(200);
        $response->assertDontSee('pagead2.googlesyndication.com');
    }

    /**
     * 5. Ad components render safely when live ads are enabled and slots are configured.
     */
    public function test_ad_components_render_ins_tags_when_configured(): void
    {
        Config::set('ads.enabled', true);
        Config::set('ads.publisher_id', 'ca-pub-1234567890123456');
        Config::set('ads.slots.leaderboard', '1111111111');
        Config::set('ads.slots.rectangle', '2222222222');
        Config::set('ads.slots.responsive', '3333333333');

        $response = $this->get('/tools/base64-image-encoder');
        $response->assertStatus(200);

        // Leaderboard slot
        $response->assertSee('data-ad-slot="1111111111"', false);
        // Rectangle slot
        $response->assertSee('data-ad-slot="2222222222"', false);
        // Responsive slot
        $response->assertSee('data-ad-slot="3333333333"', false);
    }

    /**
     * 6. Placeholders render cleanly during local development mode without external calls.
     */
    public function test_placeholder_renders_in_placeholder_mode(): void
    {
        Config::set('ads.enabled', false);
        Config::set('ads.show_placeholders', true);

        $response = $this->get('/tools/base64-image-encoder');
        $response->assertStatus(200);

        // Should see placeholder label and dimensions
        $response->assertSee('ADVERTISEMENT', false);
        $response->assertSee('Leaderboard Slot (728 × 90)', false);
        $response->assertSee('Medium Rectangle (300 × 250)', false);

        // Must NOT see live Google scripts or ins elements
        $response->assertDontSee('pagead2.googlesyndication.com');
        $response->assertDontSee('<ins class="adsbygoogle"', false);
    }

    /**
     * 7. Missing slot ID or publisher ID does not throw exceptions or crash pages.
     */
    public function test_unconfigured_ad_components_render_empty_without_errors(): void
    {
        Config::set('ads.enabled', false);
        Config::set('ads.publisher_id', null);
        Config::set('ads.show_placeholders', false);

        $routesToTest = [
            '/tools/base64-image-encoder',
            '/tools/json-to-typescript-interface',
            '/tools/base64-vanguard',
            '/tools/json-alchemist',
        ];

        foreach ($routesToTest as $route) {
            $response = $this->get($route);
            $response->assertStatus(200);
            $response->assertDontSee('ad-placeholder-box');
            $response->assertDontSee('adsbygoogle');
        }
    }
}
