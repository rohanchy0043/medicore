<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View|RedirectResponse
    {
        abort_unless(config('medicore.public_registration'), 404);

        return view('auth.register');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless(config('medicore.public_registration'), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ]);

        $pendingRole = Role::firstOrCreate(['name' => 'pending'], ['label' => 'Pending Approval']);
        $user = User::create([
            'role_id' => $pendingRole->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'is_active' => false,
        ]);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        $audit->log($request, 'user.registered', $user, ['approval_required' => true]);

        return redirect()->route('verification.notice')->with('status', 'We sent a verification link. Your clinic administrator must approve the account before you can use clinic features.');
    }
}
