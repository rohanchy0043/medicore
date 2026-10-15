<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateSuperAdmin extends Command
{
    protected $signature = 'medicore:make-admin';
    protected $description = 'Create the first MediCore Super Admin account interactively';

    public function handle(): int
    {
        if (User::whereHas('role', fn ($query) => $query->where('name', 'super_admin'))->exists()) {
            $this->components->error('A Super Admin account already exists.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Super Admin name'));
        $email = Str::lower(trim((string) $this->ask('Super Admin email')));
        $password = (string) $this->secret('Password (12 or more characters)');
        $confirmation = (string) $this->secret('Confirm password');
        if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists() || strlen($password) < 12 || ! hash_equals($password, $confirmation)) {
            $this->components->error('Provide a name, a unique valid email, and matching passwords of at least 12 characters.');

            return self::FAILURE;
        }

        $role = Role::firstOrCreate(['name' => 'super_admin'], ['label' => 'Super Admin']);
        $admin = User::create(['role_id' => $role->id, 'name' => $name, 'email' => $email, 'password' => Hash::make($password), 'is_active' => true]);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $this->components->info('Super Admin account created. Sign in with the email you entered.');

        return self::SUCCESS;
    }
}
