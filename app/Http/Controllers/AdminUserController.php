<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\LoginActivity;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\AccountSuspendedNotification;
use App\Services\AuditLogger;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    private const STAFF_ROLES = ['doctor', 'receptionist', 'pharmacist'];

    private function authorizeAdmin(): void
    {
        abort_unless(request()->user()?->hasRole('super_admin'), 403);
    }

    public function index(): View
    {
        $this->authorizeAdmin();
        $lastLogin = LoginActivity::query()->select('created_at')->whereColumn('user_id', 'users.id')->where('action', 'login')->where('succeeded', true)->latest('created_at')->limit(1);
        $users = User::query()->with('role')->whereHas('role', fn ($query) => $query->whereIn('name', [...self::STAFF_ROLES, 'pending']))
            ->addSelect(['last_login_at' => $lastLogin])->orderBy('name')->paginate(20);
        $invitations = UserInvitation::query()->with('user')->latest()->limit(10)->get();

        return view('admin.users.index', compact('users', 'invitations'));
    }

    public function create(): View
    {
        $this->authorizeAdmin();

        return view('admin.users.create', ['roles' => Role::whereIn('name', self::STAFF_ROLES)->orderBy('label')->get()]);
    }

    public function store(Request $request, InvitationService $invitations, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'in:'.implode(',', self::STAFF_ROLES)],
        ]);

        $role = Role::where('name', $data['role'])->firstOrFail();
        $user = User::create([
            'role_id' => $role->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'password' => Str::random(64), 'is_active' => false,
        ]);
        if ($data['role'] === 'doctor') {
            Doctor::firstOrCreate(['user_id' => $user->id], ['phone' => $user->phone, 'is_active' => false]);
        }
        $invitations->send($user, $request->user());
        $audit->log($request, 'user.invited', $user, ['role' => $data['role']]);

        return redirect()->route('admin.users.index')->with('success', 'Invitation sent to '.$user->email.'.');
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless($user->hasRole([...self::STAFF_ROLES, 'pending']), 404);
        abort_if($user->is($request->user()), 403, 'You cannot change your own role or status here.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', 'in:pending,'.implode(',', self::STAFF_ROLES)],
            'is_active' => ['required', 'boolean'],
        ]);
        if ($data['role'] === 'pending' && $data['is_active']) {
            return back()->withErrors(['is_active' => 'Pending accounts must remain inactive.'])->withInput();
        }
        if ($user->hasRole('pending') && $data['role'] !== 'pending' && ! $user->hasVerifiedEmail()) {
            return back()->withErrors(['role' => 'The user must verify their email before clinic access is approved.'])->withInput();
        }
        $wasActive = $user->is_active;
        $emailChanged = $user->email !== $data['email'];
        $role = Role::where('name', $data['role'])->firstOrFail();
        $user->forceFill([
            'role_id' => $role->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'is_active' => $data['is_active'],
            ...($emailChanged ? ['email_verified_at' => null] : []),
        ])->save();
        if ($emailChanged) {
            UserInvitation::query()->where('user_id', $user->id)->whereNull('accepted_at')->whereNull('revoked_at')->update(['revoked_at' => now()]);
        }

        if ($data['role'] === 'doctor') {
            $doctor = Doctor::withTrashed()->where('user_id', $user->id)->first();
            if ($doctor?->trashed()) { $doctor->restore(); }
            if (! $doctor) { $doctor = new Doctor(['user_id' => $user->id]); }
            $doctor->forceFill(['phone' => $user->phone, 'is_active' => (bool) $data['is_active']])->save();
        } elseif ($user->doctor) {
            $user->doctor->update(['is_active' => false]);
        }
        if ($emailChanged && $user->is_active) {
            $user->sendEmailVerificationNotification();
        }
        if ($wasActive && ! $user->is_active) {
            $user->notify(new AccountSuspendedNotification());
        }

        $audit->log($request, 'user.updated', $user, ['role' => $data['role'], 'is_active' => (bool) $data['is_active'], 'email_changed' => $emailChanged]);

        return redirect()->route('admin.users.index')->with('success', 'Staff account updated.');
    }

    public function resendInvitation(Request $request, User $user, InvitationService $invitations, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless($user->hasRole(self::STAFF_ROLES) && ! $user->is_active && ! $user->hasVerifiedEmail(), 404);
        $invitations->send($user, $request->user());
        $audit->log($request, 'user.invitation.resent', $user);

        return back()->with('success', 'A new invitation was sent.');
    }

    public function sendPasswordReset(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $this->authorizeAdmin();
        abort_unless($user->hasRole(self::STAFF_ROLES), 404);
        Password::sendResetLink(['email' => $user->email]);
        $audit->log($request, 'user.password_reset.sent', $user);

        return back()->with('success', 'If a reset can be issued for this account, a secure link has been sent to '.$user->email.'.');
    }
}
