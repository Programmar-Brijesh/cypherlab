<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add is_super_admin and is_active to users table if not exists
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_super_admin')) {
                $table->boolean('is_super_admin')->default(false)->after('is_admin');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('is_super_admin');
            }
        });

        // 2. Create author_profiles table
        if (!Schema::hasTable('author_profiles')) {
            Schema::create('author_profiles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete()->unique();
                $table->string('full_name');
                $table->string('title');
                $table->text('bio');
                $table->string('avatar')->nullable();
                $table->string('github_url')->nullable();
                $table->string('linkedin_url')->nullable();
                $table->string('twitter_url')->nullable();
                $table->string('website_url')->nullable();
                $table->timestamps();
            });
        }

        // 3. Add author attribution and snapshot columns to blog_builder_posts
        Schema::table('blog_builder_posts', function (Blueprint $table) {
            if (!Schema::hasColumn('blog_builder_posts', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_id')) {
                $table->foreignId('author_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_name')) {
                $table->string('author_name')->nullable()->after('author_id');
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_title')) {
                $table->string('author_title')->nullable()->after('author_name');
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_bio')) {
                $table->text('author_bio')->nullable()->after('author_title');
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_avatar')) {
                $table->string('author_avatar')->nullable()->after('author_bio');
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_github')) {
                $table->string('author_github')->nullable()->after('author_avatar');
            }
            if (!Schema::hasColumn('blog_builder_posts', 'author_linkedin')) {
                $table->string('author_linkedin')->nullable()->after('author_github');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('blog_builder_posts', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['author_id']);
            $table->dropColumn([
                'created_by',
                'author_id',
                'author_name',
                'author_title',
                'author_bio',
                'author_avatar',
                'author_github',
                'author_linkedin',
            ]);
        });

        Schema::dropIfExists('author_profiles');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_super_admin', 'is_active']);
        });
    }
};
