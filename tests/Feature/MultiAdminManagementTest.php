<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\AuthorProfile;
use App\Models\BlogBuilderPost;
use App\Models\BlogCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $regularAdmin;
    protected BlogCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Super Admin
        $this->superAdmin = User::create([
            'name' => 'Super Administrator',
            'email' => 'super_admin@cypherlab.in',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_super_admin' => true,
            'is_active' => true,
            'can_login' => true,
            'can_create_blogs' => true,
            'is_verified' => true,
        ]);

        AuthorProfile::create([
            'user_id' => $this->superAdmin->id,
            'full_name' => 'Super Administrator',
            'title' => 'Chief Technology Officer',
            'bio' => 'Super Admin and lead system architect.',
            'avatar' => 'super_avatar.webp',
            'github_url' => 'https://github.com/superadmin',
        ]);

        // 2. Regular Admin with complete profile
        $this->regularAdmin = User::create([
            'name' => 'Regular Admin',
            'email' => 'regular_admin@cypherlab.in',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_super_admin' => false,
            'is_active' => true,
            'can_login' => true,
            'can_create_blogs' => true,
            'is_verified' => true,
        ]);

        AuthorProfile::create([
            'user_id' => $this->regularAdmin->id,
            'full_name' => 'Regular Admin',
            'title' => 'Senior Technical Writer',
            'bio' => 'Engineering guides and tutorials.',
            'avatar' => 'regular_avatar.webp',
            'github_url' => 'https://github.com/regularadmin',
        ]);

        $this->category = BlogCategory::create([
            'name' => 'Architecture',
            'slug' => 'architecture',
        ]);
    }

    /**
     * Test 1: Super Admin can create a new admin account.
     */
    public function test_super_admin_can_create_new_admin(): void
    {
        $payload = [
            'name' => 'New Contributor Admin',
            'email' => 'contributor@cypherlab.in',
            'phone' => '+919876543210',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'is_active' => '1',
            'can_login' => '1',
            'can_create_blogs' => '1',
            'is_super_admin' => '0',
        ];

        $response = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->post(route('admin.users.store'), $payload);

        $response->assertRedirect(route('admin.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'New Contributor Admin',
            'email' => 'contributor@cypherlab.in',
            'is_admin' => true,
            'is_active' => true,
            'can_login' => true,
            'can_create_blogs' => true,
            'is_super_admin' => false,
        ]);

        // Audit log created
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'created_admin',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    /**
     * Test 2: Regular admin is blocked from accessing admin management (HTTP 403).
     */
    public function test_regular_admin_is_blocked_from_admin_management(): void
    {
        // GET index
        $indexResponse = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->get(route('admin.users.index'));
        $indexResponse->assertStatus(403);

        // GET create
        $createResponse = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->get(route('admin.users.create'));
        $createResponse->assertStatus(403);

        // POST store
        $storeResponse = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->post(route('admin.users.store'), [
                'name' => 'Illegal Admin',
                'email' => 'illegal@cypherlab.in',
                'password' => 'Pass123456!',
                'password_confirmation' => 'Pass123456!',
            ]);
        $storeResponse->assertStatus(403);
    }

    /**
     * Test 3: Account with can_login = false is rejected on login attempt.
     */
    public function test_disabled_login_account_is_rejected_on_login(): void
    {
        $loginDisabledAdmin = User::create([
            'name' => 'Login Disabled User',
            'email' => 'login_disabled@cypherlab.in',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_active' => true,
            'can_login' => false,
            'is_verified' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'login_disabled@cypherlab.in',
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error', 'Login access has been disabled for this account.');
        $this->assertGuest();
    }

    /**
     * Test 4: Deactivated account (is_active = false) is rejected on login.
     */
    public function test_deactivated_account_is_rejected_on_login(): void
    {
        $deactivatedUser = User::create([
            'name' => 'Deactivated User',
            'email' => 'deactivated@cypherlab.in',
            'password' => bcrypt('password123'),
            'is_admin' => true,
            'is_active' => false,
            'can_login' => true,
            'is_verified' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'deactivated@cypherlab.in',
            'password' => 'password123',
        ]);

        $response->assertSessionHas('error', 'Your account has been deactivated. Please contact an administrator.');
        $this->assertGuest();
    }

    /**
     * Test 5: Existing session is immediately invalidated when an account is deactivated mid-session.
     */
    public function test_existing_session_blocked_after_deactivation(): void
    {
        // 1. Initial request with active account succeeds
        $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin]);

        $firstResponse = $this->get(route('dashboard'));
        $firstResponse->assertStatus(200);

        // 2. Super admin deactivates the account in DB
        $this->regularAdmin->update(['is_active' => false]);

        // 3. Next request on protected route is rejected and session terminated
        $nextResponse = $this->get(route('dashboard'));
        $nextResponse->assertRedirect(route('login.page'));
        $nextResponse->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Test 6: Existing session blocked when can_login is revoked mid-session.
     */
    public function test_existing_session_blocked_when_login_permission_revoked(): void
    {
        $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin]);

        // Revoke login permission
        $this->regularAdmin->update(['can_login' => false]);

        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login.page'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Test 7: Admin without can_create_blogs is blocked from blog creation.
     */
    public function test_admin_without_blog_permission_is_blocked_from_blog_creation(): void
    {
        $this->regularAdmin->update(['can_create_blogs' => false]);

        // GET /admin/blog/create
        $getResponse = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->get(route('admin.blog.create'));

        $getResponse->assertRedirect(route('dashboard'));
        $getResponse->assertSessionHas('error');

        // POST /admin/blog/autosave
        $autosaveResponse = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->postJson(route('admin.blog.autosave'), [
                'title' => 'Disallowed Blog Attempt',
                'html' => '<p>Test</p>',
            ]);

        $autosaveResponse->assertStatus(403);
        $autosaveResponse->assertJsonFragment([
            'status' => 'error',
            'message' => 'Permission Denied: Your account does not have permission to create or publish blogs.',
        ]);

        // POST /admin/blog/save
        $saveResponse = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->post(route('admin.blog.save'), [
                'title' => 'Disallowed Blog Attempt',
                'status' => 'draft',
                'category_id' => $this->category->id,
            ]);

        $saveResponse->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('blog_builder_posts', [
            'title' => 'Disallowed Blog Attempt',
        ]);
    }

    /**
     * Test 8: Admin with can_create_blogs can successfully create blogs.
     */
    public function test_admin_with_blog_permission_can_create_blogs(): void
    {
        $this->assertTrue($this->regularAdmin->canCreateBlogs());

        $response = $this->actingAs($this->regularAdmin)
            ->withSession(['user' => $this->regularAdmin])
            ->post(route('admin.blog.save'), [
                'title' => 'Allowed Blog Post by Permitted Admin',
                'status' => 'draft',
                'category_id' => $this->category->id,
                'html' => '<p>Article body content</p>',
            ]);

        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('blog_builder_posts', [
            'title' => 'Allowed Blog Post by Permitted Admin',
            'user_id' => $this->regularAdmin->id,
            'author_id' => $this->regularAdmin->id,
        ]);
    }

    /**
     * Test 9: Super Admin retains full access even if can_create_blogs is false.
     */
    public function test_super_admin_retains_full_blog_creation_access(): void
    {
        // Even if can_create_blogs is explicitly set to false on DB column
        $this->superAdmin->update(['can_create_blogs' => false]);
        $this->superAdmin->refresh();

        // canCreateBlogs() helper returns true for Super Admin
        $this->assertTrue($this->superAdmin->canCreateBlogs());

        $response = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->get(route('admin.blog.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.blog.editor');
    }

    /**
     * Test 10: Protection prevents deactivating, demoting or revoking login of the last active Super Admin.
     */
    public function test_last_active_super_admin_protection(): void
    {
        $this->assertTrue($this->superAdmin->isLastActiveSuperAdmin());

        // Attempt to deactivate the only active Super Admin
        $deactivateResponse = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->post(route('admin.users.update', ['id' => $this->superAdmin->id]), [
                'name' => $this->superAdmin->name,
                'email' => $this->superAdmin->email,
                'is_active' => '0',
                'can_login' => '1',
                'can_create_blogs' => '1',
                'is_super_admin' => '1',
            ]);

        $deactivateResponse->assertSessionHas('error');
        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->is_active);

        // Attempt to revoke login of the only active Super Admin
        $revokeLoginResponse = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->post(route('admin.users.update', ['id' => $this->superAdmin->id]), [
                'name' => $this->superAdmin->name,
                'email' => $this->superAdmin->email,
                'is_active' => '1',
                'can_login' => '0',
                'can_create_blogs' => '1',
                'is_super_admin' => '1',
            ]);

        $revokeLoginResponse->assertSessionHas('error');
        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->can_login);

        // Attempt to demote the only active Super Admin
        $demoteResponse = $this->actingAs($this->superAdmin)
            ->withSession(['user' => $this->superAdmin])
            ->post(route('admin.users.update', ['id' => $this->superAdmin->id]), [
                'name' => $this->superAdmin->name,
                'email' => $this->superAdmin->email,
                'is_active' => '1',
                'can_login' => '1',
                'can_create_blogs' => '1',
                'is_super_admin' => '0',
            ]);

        $demoteResponse->assertSessionHas('error');
        $this->superAdmin->refresh();
        $this->assertTrue($this->superAdmin->is_super_admin);
    }
}
