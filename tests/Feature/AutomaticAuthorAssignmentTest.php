<?php

namespace Tests\Feature;

use App\Models\AuthorProfile;
use App\Models\BlogBuilderPost;
use App\Models\BlogCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AutomaticAuthorAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminComplete;
    protected User $adminIncomplete;
    protected User $secondAdmin;
    protected User $superAdmin;
    protected BlogCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Admin with complete author profile
        $this->adminComplete = User::create([
            'name' => 'Brijesh Verma',
            'email' => 'brijesh@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_active' => true,
            'is_verified' => true,
        ]);

        AuthorProfile::create([
            'user_id' => $this->adminComplete->id,
            'full_name' => 'Brijesh Verma',
            'title' => 'Full-Stack Software Engineer & Technical Author',
            'bio' => 'Building high-performance web systems and developer utilities.',
            'avatar' => 'author_brijesh.webp',
            'github_url' => 'https://github.com/brijeshverma',
            'linkedin_url' => 'https://linkedin.com/in/brijeshverma',
        ]);

        // 2. Admin with incomplete author profile (missing title, bio, photo, social)
        $this->adminIncomplete = User::create([
            'name' => 'Incomplete Admin',
            'email' => 'incomplete@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_active' => true,
            'is_verified' => true,
        ]);

        // 3. Second Admin for authorization testing
        $this->secondAdmin = User::create([
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_active' => true,
            'is_verified' => true,
        ]);

        AuthorProfile::create([
            'user_id' => $this->secondAdmin->id,
            'full_name' => 'Second Admin',
            'title' => 'Backend Engineer',
            'bio' => 'Backend and cloud architecture.',
            'avatar' => 'author_second.webp',
            'github_url' => 'https://github.com/secondadmin',
        ]);

        // 4. Super Admin
        $this->superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'super@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_super_admin' => true,
            'is_active' => true,
            'is_verified' => true,
        ]);

        $this->category = BlogCategory::create([
            'name' => 'Engineering',
            'slug' => 'engineering',
        ]);
    }

    /**
     * Test 1: Admin with incomplete profile is blocked from GET /admin/blog/create
     * and redirected to profile completion with identified missing fields.
     */
    public function test_admin_with_incomplete_profile_cannot_access_blog_creation(): void
    {
        $response = $this->actingAs($this->adminIncomplete)
            ->withSession(['user' => $this->adminIncomplete])
            ->get(route('admin.blog.create'));

        $response->assertRedirect(route('admin.profile.edit'));
        $response->assertSessionHas('warning', 'Author details must be completed before creating blogs.');
        $response->assertSessionHas('missing_fields');
    }

    /**
     * Test 2: Admin with incomplete profile cannot submit blog via save or autosave.
     */
    public function test_admin_with_incomplete_profile_cannot_submit_blog(): void
    {
        $payload = [
            'title' => 'Unauthorized Post Attempt',
            'status' => 'draft',
            'category_id' => $this->category->id,
            'html' => '<p>Content</p>',
        ];

        // JSON POST request
        $jsonResponse = $this->actingAs($this->adminIncomplete)
            ->withSession(['user' => $this->adminIncomplete])
            ->postJson(route('admin.blog.autosave'), $payload);

        $jsonResponse->assertStatus(403);
        $jsonResponse->assertJsonFragment([
            'status' => 'error',
            'message' => 'Author details must be completed before creating blogs.',
        ]);

        // Regular POST to save endpoint
        $saveResponse = $this->actingAs($this->adminIncomplete)
            ->withSession(['user' => $this->adminIncomplete])
            ->post(route('admin.blog.save'), $payload);

        $saveResponse->assertRedirect(route('admin.profile.edit'));
        $this->assertDatabaseMissing('blog_builder_posts', [
            'title' => 'Unauthorized Post Attempt',
        ]);
    }

    /**
     * Test 3: Completing the profile enables blog creation.
     */
    public function test_completing_profile_enables_blog_creation(): void
    {
        // Initially incomplete
        $this->assertFalse($this->adminIncomplete->hasCompleteProfile());

        // Create complete profile for incomplete admin
        AuthorProfile::create([
            'user_id' => $this->adminIncomplete->id,
            'full_name' => 'Incomplete Admin Resolved',
            'title' => 'Senior DevOps Engineer',
            'bio' => 'Kubernetes and CI/CD pipelines specialist.',
            'avatar' => 'devops_avatar.webp',
            'github_url' => 'https://github.com/resolvedadmin',
        ]);

        $this->adminIncomplete->refresh();
        $this->assertTrue($this->adminIncomplete->hasCompleteProfile());

        $response = $this->actingAs($this->adminIncomplete)
            ->withSession(['user' => $this->adminIncomplete])
            ->get(route('admin.blog.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.blog.editor');
    }

    /**
     * Test 4: Blog author is automatically assigned from the authenticated admin.
     */
    public function test_blog_author_is_automatically_assigned_from_authenticated_admin(): void
    {
        $payload = [
            'title' => 'Automatic Author Assignment Verification',
            'status' => 'published',
            'category_id' => $this->category->id,
            'html' => '<p>Verifying automatic author attribution logic.</p>',
            'excerpt' => 'Short excerpt',
        ];

        $response = $this->actingAs($this->adminComplete)
            ->withSession(['user' => $this->adminComplete])
            ->post(route('admin.blog.save'), $payload);

        $response->assertJson(['success' => true]);

        $post = BlogBuilderPost::where('title', 'Automatic Author Assignment Verification')->first();
        $this->assertNotNull($post);
        $this->assertEquals($this->adminComplete->id, $post->user_id);
        $this->assertEquals($this->adminComplete->id, $post->author_id);
        $this->assertEquals($this->adminComplete->id, $post->created_by);
        $this->assertEquals('Brijesh Verma', $post->author_name);
        $this->assertEquals('Full-Stack Software Engineer & Technical Author', $post->author_title);
        $this->assertEquals('Building high-performance web systems and developer utilities.', $post->author_bio);
        $this->assertEquals('author_brijesh.webp', $post->author_avatar);
    }

    /**
     * Test 5: Client cannot spoof author_id, user_id, or created_by.
     */
    public function test_client_cannot_spoof_author_or_creator_fields(): void
    {
        $payload = [
            'title' => 'Anti Spoofing Verification Post',
            'status' => 'draft',
            'category_id' => $this->category->id,
            'html' => '<p>Testing spoof defense.</p>',
            'user_id' => 9999,
            'author_id' => 9999,
            'created_by' => 9999,
            'author_name' => 'Spoofed Impostor',
        ];

        $this->actingAs($this->adminComplete)
            ->withSession(['user' => $this->adminComplete])
            ->post(route('admin.blog.save'), $payload);

        $post = BlogBuilderPost::where('title', 'Anti Spoofing Verification Post')->first();
        $this->assertNotNull($post);
        // Must be bound to authenticated admin, NOT spoofed 9999
        $this->assertEquals($this->adminComplete->id, $post->user_id);
        $this->assertEquals($this->adminComplete->id, $post->author_id);
        $this->assertEquals($this->adminComplete->id, $post->created_by);
        $this->assertEquals('Brijesh Verma', $post->author_name);
    }

    /**
     * Test 6: One admin cannot edit another admin's profile (HTTP 403).
     */
    public function test_admin_cannot_edit_another_admin_profile(): void
    {
        // adminComplete attempts to view secondAdmin's profile
        $viewResponse = $this->actingAs($this->adminComplete)
            ->withSession(['user' => $this->adminComplete])
            ->get(route('admin.profile.show', ['id' => $this->secondAdmin->id]));

        $viewResponse->assertStatus(403);

        // adminComplete attempts to update secondAdmin's profile
        $updateResponse = $this->actingAs($this->adminComplete)
            ->withSession(['user' => $this->adminComplete])
            ->post(route('admin.profile.update', ['id' => $this->secondAdmin->id]), [
                'full_name' => 'Hacked Name',
                'title' => 'Hacked Title',
                'bio' => 'Hacked Bio',
                'github_url' => 'https://github.com/hacked',
            ]);

        $updateResponse->assertStatus(403);
    }

    /**
     * Test 7: Super Admin can view and manage other author profiles.
     */
    public function test_super_admin_can_manage_other_author_profiles(): void
    {
        // Super admin can access index
        $indexResponse = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->get(route('admin.profile.index'));

        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($this->adminComplete->name);
        $indexResponse->assertSee($this->secondAdmin->name);

        // Super admin can edit second admin's profile
        $editResponse = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->get(route('admin.profile.show', ['id' => $this->secondAdmin->id]));

        $editResponse->assertStatus(200);

        // Super admin updates second admin's profile
        $updateResponse = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->post(route('admin.profile.update', ['id' => $this->secondAdmin->id]), [
                'full_name' => 'Second Admin Updated by Super',
                'title' => 'Chief Architect',
                'bio' => 'Updated bio by executive review.',
                'github_url' => 'https://github.com/superupdated',
            ]);

        $updateResponse->assertRedirect(route('admin.profile.show', ['id' => $this->secondAdmin->id]));
        $this->assertDatabaseHas('author_profiles', [
            'user_id' => $this->secondAdmin->id,
            'full_name' => 'Second Admin Updated by Super',
            'title' => 'Chief Architect',
        ]);
    }

    /**
     * Test 8: Deactivated admin is blocked from admin routes.
     */
    public function test_deactivated_admin_cannot_access_admin_routes(): void
    {
        $deactivatedAdmin = User::create([
            'name' => 'Deactivated Admin',
            'email' => 'deactivated@example.com',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_active' => false,
            'is_verified' => true,
        ]);

        $response = $this->actingAs($deactivatedAdmin)
            ->withSession(['user' => $deactivatedAdmin])
            ->get(route('admin.blog.create'));

        $response->assertRedirect(route('login.page'));
        $response->assertSessionHas('error');
    }

    /**
     * Test 9: Existing published blogs retain their historical author attribution.
     */
    public function test_existing_published_blogs_retain_author_attribution(): void
    {
        $legacyPost = BlogBuilderPost::create([
            'user_id' => $this->adminComplete->id,
            'author_id' => $this->adminComplete->id,
            'author_name' => 'Brijesh Verma Snapshot 2026',
            'author_title' => 'Lead Engineer',
            'author_bio' => 'Original historical bio text.',
            'title' => 'Legacy Engineering Post',
            'slug' => 'legacy-engineering-post',
            'html' => '<p>Legacy post body</p>',
            'status' => 'published',
            'published_at' => now()->subMonths(3),
        ]);

        // Even if admin's live profile changes, post displays snapshot
        $this->adminComplete->authorProfile->update([
            'full_name' => 'Brijesh Verma New Identity',
            'title' => 'VP of Engineering',
        ]);

        $post = BlogBuilderPost::find($legacyPost->id);
        $this->assertEquals('Brijesh Verma Snapshot 2026', $post->author_display_name);
        $this->assertEquals('Lead Engineer', $post->author_display_title);

        $renderResponse = $this->get(route('blog.show', ['slug' => $post->slug]));
        $renderResponse->assertStatus(200);
        $renderResponse->assertSee('Brijesh Verma Snapshot 2026');
        $renderResponse->assertSee('Lead Engineer');
    }
}
