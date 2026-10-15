<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserInvitation;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class InvitationController extends Controller
{
    public function show(string $token): View
    {
        $invitation = UserInvitation::with(['user.role'])->where('token_hash', hash('sha256', $token))->first();

        return view('auth.accept-invitation', [
            'invitation' => $invitation?->isUsable() ? $invitation : null,
            'token' => $token,
        ]);
    }

    public function accept(Request $request, string $token, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);
        $acceptedUser = DB::transaction(function () use ($token, $data): ?\App\Models\User {
            $invitation = UserInvitation::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (! $invitation || ! $invitation->isUsable()) {
                return null;
            }

            $user = $invitation->user()->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals($user->email, $invitation->email), 403);
            $user->forceFill(['password' => $data['password'], 'email_verified_at' => now(), 'is_active' => true])->save();
            if ($user->hasRole('doctor')) {
                $doctor = \App\Models\Doctor::withTrashed()->firstOrNew(['user_id' => $user->id]);
                if ($doctor->trashed()) { $doctor->restore(); }
                $doctor->forceFill(['phone' => $user->phone, 'is_active' => true])->save();
            }
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });

        if (! $acceptedUser) {
            return back()->withErrors(['token' => 'This invitation is invalid, expired, or already used. Ask your administrator to send a new invitation.']);
        }

        Auth::login($acceptedUser);
        $request->session()->regenerate();
        $audit->log($request, 'user.invitation.accepted', $acceptedUser);

        return redirect()->route('dashboard')->with('status', 'Your invitation is accepted. Welcome to MediCore.');
    }
}
