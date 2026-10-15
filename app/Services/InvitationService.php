<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\StaffInvitationNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InvitationService
{
    public function send(User $user, ?User $inviter): UserInvitation
    {
        UserInvitation::query()->where('user_id', $user->id)->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);

        $token = Str::random(64);
        $days = max(1, (int) config('medicore.invitation_expiry_days', 7));
        $invitation = UserInvitation::create([
            'user_id' => $user->id,
            'invited_by' => $inviter?->id,
            'email' => $user->email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays($days),
        ]);

        $user->notify(new StaffInvitationNotification($token, $days));

        return $invitation;
    }
}
