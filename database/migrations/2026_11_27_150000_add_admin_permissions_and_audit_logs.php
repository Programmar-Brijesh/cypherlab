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
        // 1. Add independent permission fields and last_login_at to users table
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'can_login')) {
                $table->boolean('can_login')->default(true)->after('is_active');
            }
            if (!Schema::hasColumn('users', 'can_create_blogs')) {
                $table->boolean('can_create_blogs')->default(true)->after('can_login');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('can_create_blogs');
            }
        });

        // 2. Create admin_audit_logs table
        if (!Schema::hasTable('admin_audit_logs')) {
            Schema::create('admin_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action'); // e.g. 'created_admin', 'updated_permissions', 'deactivated_admin', 'login_rejected'
                $table->json('details')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['can_login', 'can_create_blogs', 'last_login_at']);
        });
    }
};
