<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user?->isCustomer()) {
            return redirect()->route('portal.dashboard');
        }

        // a staff member signed in to the admin panel still gets the customer form (with a note)
        return view('portal.login', ['signedInStaff' => $user?->isInternal() ? $user : null]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('These details do not match our records.')]);
        }

        $user = $request->user();
        if (! $user->isCustomer()) {
            // employee accounts never use the customer portal (they sign in on their own, unlisted portal)
            Auth::logout();
            throw ValidationException::withMessages(['email' => __('These details do not match our records.')]);
        }
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login')->with('flash', __('You have been signed out.'));
    }
}
