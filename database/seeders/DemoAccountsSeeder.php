<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoAccountsSeeder extends Seeder
{
    private const DEMO_ACCOUNTS = [
        ['email' => 'admin@medicore.test', 'name' => 'MediCore Demo Administrator', 'role' => 'super_admin', 'password' => 'MediCoreAdmin!2026'],
        ['email' => 'doctor@medicore.test', 'name' => 'MediCore Demo Doctor', 'role' => 'doctor', 'password' => 'MediCoreDoctor!2026'],
        ['email' => 'reception@medicore.test', 'name' => 'MediCore Demo Receptionist', 'role' => 'receptionist', 'password' => 'MediCoreReception!2026'],
        ['email' => 'pharmacy@medicore.test', 'name' => 'MediCore Demo Pharmacist', 'role' => 'pharmacist', 'password' => 'MediCorePharmacy!2026'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo accounts are only seeded when APP_ENV is local or testing.');

            return;
        }

        $permissionNames = ['patients.view', 'patients.manage', 'appointments.manage', 'consultations.manage', 'pharmacy.manage', 'billing.manage', 'reports.view', 'settings.manage'];
        foreach ($permissionNames as $name) {
            Permission::firstOrCreate(['name' => $name], ['label' => Str::headline($name)]);
        }

        $roleLabels = ['super_admin' => 'Super Admin', 'doctor' => 'Doctor', 'receptionist' => 'Receptionist', 'pharmacist' => 'Pharmacist'];
        $roles = collect($roleLabels)->map(fn (string $label, string $name) => Role::firstOrCreate(['name' => $name], ['label' => $label]));
        $permissionMap = [
            'doctor' => ['patients.view', 'appointments.manage', 'consultations.manage'],
            'receptionist' => ['patients.view', 'patients.manage', 'appointments.manage', 'billing.manage'],
            'pharmacist' => ['pharmacy.manage', 'billing.manage'],
        ];
        foreach ($permissionMap as $role => $names) {
            $roles[$role]->permissions()->sync(Permission::whereIn('name', $names)->pluck('id'));
        }

        $users = [];
        foreach (self::DEMO_ACCOUNTS as $account) {
            $user = User::withTrashed()->where('email', $account['email'])->first();
            if ($user?->trashed()) {
                $user->restore();
            }
            $user ??= new User();
            $user->forceFill([
                'role_id' => $roles[$account['role']]->id,
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => $account['password'],
                'email_verified_at' => now(),
                'is_active' => true,
            ])->save();
            $users[$account['role']] = $user;
        }

    }
}
