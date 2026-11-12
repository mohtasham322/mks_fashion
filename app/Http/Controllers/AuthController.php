<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Page shells for the Livewire auth forms + logout. */
class AuthController extends Controller
{
    public function login(): View
    {
        return view('auth.login');
    }

    public function register(): View
    {
        return view('auth.register');
    }

    public function forgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function resetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    /** Not behind `guest`: a signed-in customer can still switch to a staff account here. */
    public function adminLogin(Request $request): View|RedirectResponse
    {
        if ($request->user()?->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function logout(Request $request): RedirectResponse
    {
        $wasStaff = (bool) $request->user()?->canAccessAdmin();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($wasStaff ? 'admin.login' : 'home')
            ->with('toast', ['message' => 'You have been signed out.', 'type' => 'success']);
    }
}
