<?php

namespace Tests\Feature;

use App\Models\BlogBuilderPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialPolicyAndAuthorTest extends TestCase
{
    use RefreshDatabase;

    public function test_editorial_policy_page_renders_successfully(): void
    {
        $response = $this->get(route('editorial.policy'));

        $response->assertStatus(200);
        $response->assertSee('Editorial Policy & Standards', false);
        $response->assertSee('Publication Mission & Purpose', false);
        $response->assertSee('Author Expertise & Oversight (E-E-A-T)', false);
        $response->assertSee('Code Verification & Fact-Checking', false);
        $response->assertSee('Corrections & Maintenance Policy', false);
        $response->assertSee('AI Tools & Human Oversight Policy', false);
        $response->assertSee(config('site.contact.email'));
    }

    public function test_editorial_policy_is_linked_in_footer_and_about(): void
    {
        $aboutResponse = $this->get(route('about'));
        $aboutResponse->assertStatus(200);
        $aboutResponse->assertSee(route('editorial.policy'));

        $termsResponse = $this->get(route('terms'));
        $termsResponse->assertStatus(200);
        $termsResponse->assertSee(route('editorial.policy'));
    }

    public function test_sitemap_includes_editorial_policy(): void
    {
        $response = $this->get(route('sitemap'));

        $response->assertStatus(200);
        $response->assertSee('/editorial-policy');
    }

    public function test_blog_post_renders_author_attribution_linked_to_about(): void
    {
        $user = User::create([
            'name' => 'Brijesh Verma',
            'email' => 'brijesh_test@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
        ]);

        $post = BlogBuilderPost::create([
            'user_id' => $user->id,
            'title' => 'Test Article for Author Attribution',
            'slug' => 'test-article-for-author-attribution',
            'html' => '<p>Test body content</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get(route('blog.show', ['slug' => $post->slug]));

        $response->assertStatus(200);
        $response->assertSee(route('about'));
        $response->assertSee('Brijesh Verma');
        $response->assertSee('Written by Brijesh Verma');
    }
}
