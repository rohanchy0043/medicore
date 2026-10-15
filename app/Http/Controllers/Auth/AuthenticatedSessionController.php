<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View { return view('auth.login'); }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string'], 'remember' => ['sometimes', 'boolean']]);
        $account = User::where('email', $credentials['email'])->first();
        if (! $account || ! Hash::check($credentials['password'], $account->password)) {
            LoginActivity::create(['user_id' => $account?->id, 'email' => $credentials['email'], 'action' => 'login', 'succeeded' => false, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        if (! $account->is_active && ! $account->hasRole('pending')) {
            LoginActivity::create(['user_id' => $account->id, 'email' => $credentials['email'], 'action' => 'login', 'succeeded' => false, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
            throw ValidationException::withMessages(['email' => 'This account is suspended or inactive. Contact your clinic administrator.']);
        }
        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        if (! Auth::user()?->role) {
            LoginActivity::create(['user_id' => $account->id, 'email' => $credentials['email'], 'action' => 'login', 'succeeded' => false, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'This account is not assigned a clinic role.']);
        }
        LoginActivity::create(['user_id' => $account->id, 'email' => $credentials['email'], 'action' => 'login', 'succeeded' => true, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
        $request->session()->regenerate();
        if (! $account->hasVerifiedEmail() || $account->hasRole('pending')) {
            return redirect()->route('verification.notice');
        }
        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        LoginActivity::create(['user_id' => $request->user()->id, 'email' => $request->user()->email, 'action' => 'logout', 'succeeded' => true, 'ip_address' => $request->ip(), 'user_agent' => substr((string) $request->userAgent(), 0, 1000)]);
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}
