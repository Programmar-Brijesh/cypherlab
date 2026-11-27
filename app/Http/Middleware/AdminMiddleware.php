<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sessionUser = Auth::user() ?? Session::get('user');

        if (!$sessionUser) {
            return redirect()->route('login.page')->with('error', 'Please log in to access this page.');
        }

        // Recheck account status fresh from the database on every protected request
        $user = \App\Models\User::find($sessionUser->id);

        if (!$user) {
            Auth::logout();
            Session::forget('user');
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login.page')->with('error', 'Account not found. Active session terminated.');
        }

        if (!$user->is_admin) {
            return redirect()->route('blog.index')->with('error', 'Access Denied: Only admins can access blog creation.');
        }

        if (isset($user->is_active) && !$user->is_active) {
            Auth::logout();
            Session::forget('user');
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login.page')->with('error', 'Your administrator account has been deactivated. Active session terminated.');
        }

        if (isset($user->can_login) && !$user->can_login) {
            Auth::logout();
            Session::forget('user');
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login.page')->with('error', 'Your login permission has been revoked. Active session terminated.');
        }

        // Keep fresh state in session and auth
        Session::put('user', $user);
        Auth::setUser($user);

        return $next($request);
    }
}
