<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Customer account settings.
 * The display name can be changed once (it appears on PODs and invoices); phone and language any time;
 * email only with the current password. Company, GSTIN and billing details are changed by the account manager.
 */
class AccountController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('customer.industry');

        return view('portal.account', [
            'user' => $user,
            'c' => $user->customer,
            'team' => $user->customer->users()->orderBy('name')->get(['id', 'name', 'email', 'last_login_at']),
            'tokens' => $user->tokens()->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s-]{8,20}$/'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'locale' => ['required', Rule::in(array_keys(config('baaz.locales')))],
            'current_password' => ['nullable', 'string'],
        ]);

        if ($data['name'] !== $user->name) {
            if (! $user->canChangeName()) {
                return back()->withErrors(['name' => __('Your name was already changed once on :date. Please ask your account manager for another change.', ['date' => $user->name_changed_at->format('d M Y')])])->withInput();
            }
            $user->name = $data['name'];
            $user->name_changed_at = now();
        }
        if ($data['email'] !== $user->email) {
            if (! Hash::check((string) ($data['current_password'] ?? ''), $user->password)) {
                return back()->withErrors(['current_password' => __('Enter your current password to change the sign-in email.')])->withInput();
            }
            $user->email = $data['email'];
        }
        $user->phone = $data['phone'] ?? null;
        $user->locale = $data['locale'];
        $user->save();

        return redirect()->route('portal.account')->with('flash', __('Your details are saved.'));
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ]);
        $request->user()->forceFill(['password' => $request->input('password')])->save();
        Auth::logoutOtherDevices($request->input('password'));

        return redirect()->route('portal.account')->with('flash', __('Password changed. Other devices have been signed out.'));
    }
}
