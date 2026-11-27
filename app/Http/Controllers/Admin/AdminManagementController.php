<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class AdminManagementController extends Controller
{
    /**
     * Ensure current user is an authenticated active Super Admin.
     */
    private function authorizeSuperAdmin(): User
    {
        $currentUser = Auth::user() ?? Session::get('user');

        if (!$currentUser || !$currentUser->is_admin) {
            abort(403, 'Access Denied: Administrator authentication required.');
        }

        // Recheck fresh user from database
        $freshUser = User::find($currentUser->id);

        if (!$freshUser || !$freshUser->isActive() || !$freshUser->isSuperAdmin()) {
            abort(403, 'Access Denied: Only Super Admins can access administrator management.');
        }

        return $freshUser;
    }

    /**
     * List all admin accounts with search and status filters.
     */
    public function index(Request $request)
    {
        $superAdmin = $this->authorizeSuperAdmin();

        $query = User::where('is_admin', true);

        // Search filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            match ($request->status) {
                'active' => $query->where('is_active', true),
                'deactivated' => $query->where('is_active', false),
                'login_disabled' => $query->where('can_login', false),
                'blog_disabled' => $query->where('can_create_blogs', false),
                'super_admin' => $query->where('is_super_admin', true),
                default => null,
            };
        }

        $admins = $query->with('authorProfile')
            ->orderByDesc('is_super_admin')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $recentLogs = AdminAuditLog::with(['user', 'targetUser'])
            ->latest('id')
            ->take(8)
            ->get();

        return view('admin.users.index', compact('admins', 'superAdmin', 'recentLogs'));
    }

    /**
     * Show form to create a new admin account.
     */
    public function create()
    {
        $superAdmin = $this->authorizeSuperAdmin();
        return view('admin.users.create', compact('superAdmin'));
    }

    /**
     * Store a newly created admin account.
     */
    public function store(Request $request)
    {
        $superAdmin = $this->authorizeSuperAdmin();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'is_active' => 'nullable|boolean',
            'can_login' => 'nullable|boolean',
            'can_create_blogs' => 'nullable|boolean',
            'is_super_admin' => 'nullable|boolean',
        ]);

        $newAdmin = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'is_admin' => true,
            'is_verified' => true,
            'is_active' => $request->boolean('is_active', true),
            'can_login' => $request->boolean('can_login', true),
            'can_create_blogs' => $request->boolean('can_create_blogs', true),
            'is_super_admin' => $request->boolean('is_super_admin', false),
        ]);

        AdminAuditLog::record('created_admin', $newAdmin->id, [
            'name' => $newAdmin->name,
            'email' => $newAdmin->email,
            'is_super_admin' => $newAdmin->is_super_admin,
            'is_active' => $newAdmin->is_active,
            'can_login' => $newAdmin->can_login,
            'can_create_blogs' => $newAdmin->can_create_blogs,
        ], $superAdmin->id);

        return redirect()->route('admin.users.index')
            ->with('success', "Admin account for '{$newAdmin->name}' created successfully.");
    }

    /**
     * Show form to edit an admin account.
     */
    public function edit($id)
    {
        $superAdmin = $this->authorizeSuperAdmin();
        $admin = User::where('is_admin', true)->findOrFail($id);

        return view('admin.users.edit', compact('admin', 'superAdmin'));
    }

    /**
     * Update an admin account and permissions.
     */
    public function update(Request $request, $id)
    {
        $superAdmin = $this->authorizeSuperAdmin();
        $admin = User::where('is_admin', true)->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $admin->id,
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8|confirmed',
            'is_active' => 'nullable|boolean',
            'can_login' => 'nullable|boolean',
            'can_create_blogs' => 'nullable|boolean',
            'is_super_admin' => 'nullable|boolean',
        ]);

        $newIsActive = $request->boolean('is_active');
        $newCanLogin = $request->boolean('can_login');
        $newIsSuperAdmin = $request->boolean('is_super_admin');
        $newCanCreateBlogs = $request->boolean('can_create_blogs');

        // Super Admin Protection: Prevent deactivating, disabling login, or demoting the last active Super Admin
        if ($admin->isLastActiveSuperAdmin()) {
            if (!$newIsActive) {
                return back()->withInput()->with('error', 'Protection Violation: Cannot deactivate the last remaining active Super Admin account.');
            }
            if (!$newCanLogin) {
                return back()->withInput()->with('error', 'Protection Violation: Cannot revoke login access for the last remaining active Super Admin account.');
            }
            if (!$newIsSuperAdmin) {
                return back()->withInput()->with('error', 'Protection Violation: Cannot demote the last remaining active Super Admin account.');
            }
        }

        $changes = [];
        if ($admin->name !== $request->name) $changes['name'] = ['from' => $admin->name, 'to' => $request->name];
        if ($admin->email !== $request->email) $changes['email'] = ['from' => $admin->email, 'to' => $request->email];
        if ($admin->is_active !== $newIsActive) $changes['is_active'] = ['from' => $admin->is_active, 'to' => $newIsActive];
        if ($admin->can_login !== $newCanLogin) $changes['can_login'] = ['from' => $admin->can_login, 'to' => $newCanLogin];
        if ($admin->can_create_blogs !== $newCanCreateBlogs) $changes['can_create_blogs'] = ['from' => $admin->can_create_blogs, 'to' => $newCanCreateBlogs];
        if ($admin->is_super_admin !== $newIsSuperAdmin) $changes['is_super_admin'] = ['from' => $admin->is_super_admin, 'to' => $newIsSuperAdmin];

        $admin->name = $request->name;
        $admin->email = $request->email;
        $admin->phone = $request->phone;
        $admin->is_active = $newIsActive;
        $admin->can_login = $newCanLogin;
        $admin->can_create_blogs = $newCanCreateBlogs;
        $admin->is_super_admin = $newIsSuperAdmin;

        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
            $changes['password'] = 'Password was reset';
        }

        $admin->save();

        AdminAuditLog::record('updated_admin_permissions', $admin->id, $changes, $superAdmin->id);

        return redirect()->route('admin.users.index')
            ->with('success', "Admin account for '{$admin->name}' updated successfully.");
    }

    /**
     * Fast toggle for permissions.
     */
    public function togglePermission(Request $request, $id)
    {
        $superAdmin = $this->authorizeSuperAdmin();
        $admin = User::where('is_admin', true)->findOrFail($id);

        $permission = $request->permission; // 'is_active', 'can_login', 'can_create_blogs'
        if (!in_array($permission, ['is_active', 'can_login', 'can_create_blogs'])) {
            abort(400, 'Invalid permission specified.');
        }

        $newValue = !$admin->{$permission};

        // Last Super Admin Protection
        if ($admin->isLastActiveSuperAdmin() && in_array($permission, ['is_active', 'can_login']) && !$newValue) {
            return back()->with('error', "Protection Violation: Cannot disable {$permission} on the last active Super Admin.");
        }

        $oldValue = $admin->{$permission};
        $admin->{$permission} = $newValue;
        $admin->save();

        AdminAuditLog::record('toggle_permission', $admin->id, [
            'permission' => $permission,
            'from' => $oldValue,
            'to' => $newValue,
        ], $superAdmin->id);

        $label = match($permission) {
            'is_active' => 'Account Status',
            'can_login' => 'Login Access',
            'can_create_blogs' => 'Blog Creation Permission',
        };

        return back()->with('success', "{$label} for '{$admin->name}' set to " . ($newValue ? 'ENABLED' : 'DISABLED') . '.');
    }
}
