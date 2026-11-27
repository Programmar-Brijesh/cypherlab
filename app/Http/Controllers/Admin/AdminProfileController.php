<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuthorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

class AdminProfileController extends Controller
{
    /**
     * Show author profile editor for the authenticated admin (or target admin if Super Admin).
     */
    public function edit(Request $request, $id = null)
    {
        $currentUser = Auth::user() ?? Session::get('user');

        if (!$currentUser || !$currentUser->is_admin) {
            abort(403, 'Unauthorized: Admin access required.');
        }

        if (isset($currentUser->is_active) && !$currentUser->is_active) {
            Auth::logout();
            Session::forget('user');
            return redirect()->route('login.page')->with('error', 'Your administrator account has been deactivated.');
        }

        $targetId = $id ?: ($request->route('id') ?: $request->input('id'));

        // If target ID provided, check authorization
        if ($targetId !== null && (int) $targetId !== (int) $currentUser->id) {
            if (!$currentUser->isSuperAdmin()) {
                abort(403, 'Unauthorized: Only Super Admins can view or edit other author profiles.');
            }
            $targetUser = User::findOrFail($targetId);
        } else {
            $targetUser = $currentUser;
        }

        $profile = $targetUser->authorProfile ?: new AuthorProfile(['user_id' => $targetUser->id, 'full_name' => $targetUser->name]);
        $missingFields = $profile->missingFields();

        return view('admin.profile.edit', compact('targetUser', 'profile', 'missingFields', 'currentUser'));
    }

    /**
     * Update author profile for authenticated admin (or target admin if Super Admin).
     */
    public function update(Request $request, $id = null)
    {
        $currentUser = Auth::user() ?? Session::get('user');

        if (!$currentUser || !$currentUser->is_admin) {
            abort(403, 'Unauthorized: Admin access required.');
        }

        if (isset($currentUser->is_active) && !$currentUser->is_active) {
            Auth::logout();
            Session::forget('user');
            return redirect()->route('login.page')->with('error', 'Your administrator account has been deactivated.');
        }

        $targetId = $id ?: ($request->route('id') ?: $request->input('id'));

        // Check permission if editing another admin's profile
        if ($targetId !== null && (int) $targetId !== (int) $currentUser->id) {
            if (!$currentUser->isSuperAdmin()) {
                abort(403, 'Unauthorized: Only Super Admins can edit other author profiles.');
            }
            $targetUser = User::findOrFail($targetId);
        } else {
            $targetUser = $currentUser;
        }

        $profile = $targetUser->authorProfile ?: new AuthorProfile(['user_id' => $targetUser->id]);

        $request->validate([
            'full_name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'bio' => 'required|string|max:2000',
            'avatar' => $profile->avatar ? 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048' : 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'github_url' => 'nullable|url',
            'linkedin_url' => 'nullable|url',
            'twitter_url' => 'nullable|url',
            'website_url' => 'nullable|url',
        ], [
            'avatar.required' => 'A profile photo is mandatory for author verification.',
        ]);

        // Validate that at least one of github_url or linkedin_url is present
        if (empty(trim((string) $request->github_url)) && empty(trim((string) $request->linkedin_url))) {
            return back()->withInput()->withErrors([
                'social' => 'You must provide at least one verified professional social link (GitHub or LinkedIn URL).'
            ]);
        }

        // Handle avatar upload if provided
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');
            $uploadDir = public_path('uploads/authors');
            if (!File::isDirectory($uploadDir)) {
                File::makeDirectory($uploadDir, 0755, true, true);
            }

            // Remove old avatar if exists and local
            if ($profile->avatar && File::exists($uploadDir . '/' . $profile->avatar)) {
                File::delete($uploadDir . '/' . $profile->avatar);
            }

            $filename = 'author_' . $targetUser->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $profile->avatar = $filename;
        }

        $profile->full_name = $request->full_name;
        $profile->title = $request->title;
        $profile->bio = $request->bio;
        $profile->github_url = $request->github_url;
        $profile->linkedin_url = $request->linkedin_url;
        $profile->twitter_url = $request->twitter_url;
        $profile->website_url = $request->website_url;
        $profile->user_id = $targetUser->id;
        $profile->save();

        // Also sync User name with full_name
        if ($targetUser->name !== $request->full_name) {
            $targetUser->name = $request->full_name;
            $targetUser->save();
        }

        // Refresh session if editing own profile
        if ((int) $targetUser->id === (int) $currentUser->id) {
            Session::put('user', $targetUser);
        }

        $redirectRoute = (int) $targetUser->id === (int) $currentUser->id
            ? route('admin.profile.edit')
            : route('admin.profile.show', ['id' => $targetUser->id]);

        return redirect($redirectRoute)
            ->with('success', 'Author profile completed and verified successfully! You are now eligible to publish engineering articles.');
    }

    /**
     * List all author profiles (Super Admin only).
     */
    public function index()
    {
        $currentUser = Auth::user() ?? Session::get('user');

        if (!$currentUser || !$currentUser->is_admin || !$currentUser->isSuperAdmin()) {
            abort(403, 'Unauthorized: Only Super Admins can manage all author profiles.');
        }

        $admins = User::where('is_admin', true)->with('authorProfile')->orderBy('id')->get();

        return view('admin.profile.index', compact('admins', 'currentUser'));
    }
}
