<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureRole;
use App\Mail\LoginCodeMail;
use App\Models\LoginOtp;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Team sign-in for /portals: email + password, then a 6-digit code sent by email.
 * There is no sign-up route: accounts are created by the owner in the admin panel.
 */
class AuthController extends Controller
{
    private const MINUTES = 10;

    private const MAX_ATTEMPTS = 5;

    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user?->isInternal() && (int) $request->session()->get(EnsureRole::SESSION_KEY) === $user->id) {
            return redirect($user->homeUrl());
        }

        return view('internal.login', ['step' => 'password']);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'max:190']]);

        $user = User::where('email', $data['email'])->first();
        // one generic answer for every failure: never reveal whether an email is a team account
        if (! $user || ! $user->is_active || ! $user->isInternal() || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => __('These details do not match our records.')]);
        }

        $code = (string) random_int(100000, 999999);
        LoginOtp::where('user_id', $user->id)->whereNull('used_at')->update(['used_at' => now()]); // older codes die
        LoginOtp::create(['user_id' => $user->id, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::MINUTES), 'ip' => $request->ip()]);

        Mail::to($user->email)->send(new LoginCodeMail(explode(' ', $user->name)[0], $code, self::MINUTES));
        NotificationLog::create([
            'channel' => 'email', 'recipient' => $user->email, 'template' => 'portal_login_code',
            'payload' => ['text' => 'Sign-in code sent (the code itself is never stored).'],
            'driver' => config('mail.default'), 'status' => in_array(config('mail.default'), ['log', 'array'], true) ? 'logged' : 'sent',
            'notifiable_type' => User::class, 'notifiable_id' => $user->id,
        ]);

        $request->session()->put('otp_user_id', $user->id);
        // demo convenience only: with no mail server configured on a local machine, show the code on screen
        if (app()->isLocal() && in_array(config('mail.default'), ['log', 'array'], true)) {
            $request->session()->flash('demo_code', $code);
        }

        return redirect()->route('internal.verify');
    }

    public function verifyForm(Request $request): View|RedirectResponse
    {
        $user = User::find($request->session()->get('otp_user_id'));
        if (! $user) {
            return redirect()->route('internal.login');
        }

        return view('internal.login', ['step' => 'code', 'email' => $user->email]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);
        $user = User::find($request->session()->get('otp_user_id'));
        $otp = $user ? LoginOtp::where('user_id', $user->id)->whereNull('used_at')->latest('id')->first() : null;

        if (! $user || ! $otp || $otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            $otp?->update(['used_at' => now()]);
            $request->session()->forget('otp_user_id');

            return redirect()->route('internal.login')->withErrors(['email' => __('The code has expired. Please sign in again.')]);
        }
        if (! Hash::check($request->input('code'), $otp->code_hash)) {
            $otp->increment('attempts');

            throw ValidationException::withMessages(['code' => __('That code is not right. :n tries left.', ['n' => self::MAX_ATTEMPTS - $otp->attempts])]);
        }

        $otp->update(['used_at' => now()]);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('otp_user_id');
        $request->session()->put(EnsureRole::SESSION_KEY, $user->id);
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended($user->homeUrl());
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('internal.login')->with('flash', __('You have been signed out.'));
    }
}
