<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthorProfileComplete
{
    /**
     * Handle an incoming request.
     * Enforce mandatory author profile completion before allowing blog creation or submission.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user() ?? Session::get('user');

        if (!$user) {
            return redirect()->route('login.page')->with('error', 'Please log in to continue.');
        }

        // 1. Verify can_create_blogs permission (Super Admin always allowed)
        if ($user->is_admin && method_exists($user, 'canCreateBlogs') && !$user->canCreateBlogs()) {
            if ($request->expectsJson() || $request->ajax() || $request->isJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Permission Denied: Your account does not have permission to create or publish blogs.',
                ], 403);
            }

            return redirect()->route('dashboard')
                ->with('error', 'Permission Denied: Your account does not have permission to create blogs.');
        }

        // 2. Only enforce mandatory author profile completion for admins attempting to create/store blogs
        if ($user->is_admin && method_exists($user, 'hasCompleteProfile') && !$user->hasCompleteProfile()) {
            $missingFields = $user->getMissingProfileFields();

            if ($request->expectsJson() || $request->ajax() || $request->isJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Author details must be completed before creating blogs.',
                    'missing_fields' => $missingFields,
                    'redirect' => route('admin.profile.edit'),
                ], 403);
            }

            return redirect()->route('admin.profile.edit')
                ->with('warning', 'Author details must be completed before creating blogs.')
                ->with('missing_fields', $missingFields);
        }

        return $next($request);
    }
}
