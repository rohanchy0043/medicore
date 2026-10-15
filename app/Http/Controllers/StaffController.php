<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StaffController extends Controller
{
    private function admin(): void { abort_unless(request()->user()->hasRole('super_admin'), 403); }
    public function index(): View { $this->admin(); return view('staff.index', ['staff' => User::with('role')->whereHas('role', fn ($q) => $q->whereIn('name', ['doctor','receptionist','pharmacist']))->orderBy('name')->paginate(20)]); }
    public function create(): View { $this->admin(); return view('staff.form', ['staffMember' => new User()]); }
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); $data = $request->validate(['name' => ['required','string','max:120'], 'email' => ['required','email','unique:users,email'], 'phone' => ['nullable','string','max:40'], 'role' => ['required','in:receptionist,pharmacist'], 'password' => ['required','string','min:12']]);
        $role = Role::where('name', $data['role'])->firstOrFail();
        $user = User::create(['role_id' => $role->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => Hash::make($data['password']), 'is_active' => true]);
        $user->sendEmailVerificationNotification();
        $audit->log($request, 'staff.created', $user); return redirect()->route('staff.index')->with('success', 'Staff account created.');
    }
    public function edit(User $staffMember): View
    {
        $this->admin(); abort_unless($staffMember->hasRole(['receptionist','pharmacist']), 404);
        return view('staff.form', compact('staffMember'));
    }
    public function update(Request $request, User $staffMember, AuditLogger $audit): RedirectResponse
    {
        $this->admin(); abort_unless($staffMember->hasRole(['receptionist','pharmacist']), 404);
        $data = $request->validate(['name' => ['required','string','max:120'], 'email' => ['required','email','unique:users,email,'.$staffMember->id], 'phone' => ['nullable','string','max:40'], 'role' => ['required','in:receptionist,pharmacist'], 'password' => ['nullable','string','min:12'], 'is_active' => ['sometimes','boolean']]);
        $emailChanged = $staffMember->email !== $data['email'];
        $staffMember->update(['role_id' => Role::where('name',$data['role'])->value('id'), 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'is_active' => $data['is_active'] ?? false, ...(!empty($data['password']) ? ['password' => Hash::make($data['password'])] : [])]);
        if ($emailChanged) {
            $staffMember->forceFill(['email_verified_at' => null])->save();
            if ($staffMember->is_active) { $staffMember->sendEmailVerificationNotification(); }
        }
        if (! empty($data['password'])) { $staffMember->notify(new PasswordChangedNotification()); }
        $audit->log($request, 'staff.updated', $staffMember); return redirect()->route('staff.index')->with('success', 'Staff account updated.');
    }
}
