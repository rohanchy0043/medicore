<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use App\Notifications\PasswordChangedNotification;
use App\Services\AuditLogger;

class ProfileController extends Controller
{
    public function edit(): View { return view('profile.edit'); }
    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id], 'phone' => ['nullable', 'string', 'max:40'], 'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        unset($data['profile_photo']);
        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path) { Storage::disk('public')->delete($user->profile_photo_path); }
            $data['profile_photo_path'] = $request->file('profile_photo')->store('profiles', 'public');
        }
        $emailChanged = $user->email !== $data['email'];
        $user->fill($data);
        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null]);
        }
        $user->save();
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
        $audit->log($request, 'profile.updated', $user, ['email_changed' => $emailChanged]);
        return back()->with($emailChanged ? 'status' : 'success', $emailChanged ? 'Profile updated. Verify your new email address to continue.' : 'Profile updated.');
    }
    public function password(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'confirmed', Password::defaults()]]);
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($data['password']), 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();
        $user->notify(new PasswordChangedNotification());
        $audit->log($request, 'profile.password.changed', $user);
        return back()->with('success', 'Password changed.');
    }
}
