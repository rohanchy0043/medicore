<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = ['patients.view', 'patients.manage', 'appointments.manage', 'consultations.manage', 'pharmacy.manage', 'billing.manage', 'reports.view', 'settings.manage'];
        foreach ($permissions as $permission) {
            \App\Models\Permission::firstOrCreate(['name' => $permission], ['label' => Str::headline($permission)]);
        }
        $roles = collect([
            'super_admin' => 'Super Admin', 'doctor' => 'Doctor', 'receptionist' => 'Receptionist', 'pharmacist' => 'Pharmacist', 'pending' => 'Pending Approval',
        ])->map(fn ($label, $name) => Role::firstOrCreate(['name' => $name], ['label' => $label]));
        $map = [
            'doctor' => ['patients.view', 'appointments.manage', 'consultations.manage'],
            'receptionist' => ['patients.view', 'patients.manage', 'appointments.manage', 'billing.manage'],
            'pharmacist' => ['pharmacy.manage', 'billing.manage'],
        ];
        foreach ($map as $role => $abilities) {
            $roles[$role]->permissions()->sync(\App\Models\Permission::whereIn('name', $abilities)->pluck('id'));
        }

        if (! app()->environment(['local', 'testing'])) { return; }

        $admin = User::firstOrCreate(['email' => 'admin@medicore.test'], ['name' => 'MediCore Administrator', 'role_id' => $roles['super_admin']->id, 'password' => Hash::make('password'), 'phone' => '+977-9800000000', 'email_verified_at' => now(), 'is_active' => true]);
        $receptionist = User::firstOrCreate(['email' => 'reception@medicore.test'], ['name' => 'Samira Reception', 'role_id' => $roles['receptionist']->id, 'password' => Hash::make('password'), 'email_verified_at' => now(), 'is_active' => true]);
        $doctorUser = User::firstOrCreate(['email' => 'doctor@medicore.test'], ['name' => 'Dr. Alex Sharma', 'role_id' => $roles['doctor']->id, 'password' => Hash::make('password'), 'email_verified_at' => now(), 'is_active' => true]);
        $pharmacist = User::firstOrCreate(['email' => 'pharmacy@medicore.test'], ['name' => 'Mina Pharmacy', 'role_id' => $roles['pharmacist']->id, 'password' => Hash::make('password'), 'email_verified_at' => now(), 'is_active' => true]);
        $this->call(DemoAccountsSeeder::class);
        $admin = User::where('email', 'admin@medicore.test')->firstOrFail();
        $receptionist = User::where('email', 'reception@medicore.test')->firstOrFail();
        $doctorUser = User::where('email', 'doctor@medicore.test')->firstOrFail();
        $pharmacist = User::where('email', 'pharmacy@medicore.test')->firstOrFail();
        foreach ([$admin, $receptionist, $doctorUser, $pharmacist] as $seedUser) {
            if (! $seedUser->hasVerifiedEmail()) {
                $seedUser->forceFill(['email_verified_at' => now()])->save();
            }
        }
        $specialty = Specialization::firstOrCreate(['name' => 'General Practice']);
        $doctor = Doctor::firstOrCreate(['user_id' => $doctorUser->id], ['specialization_id' => $specialty->id, 'license_number' => 'DEMO-LIC-001', 'qualification' => 'MBBS', 'consultation_fee' => 1500, 'phone' => '+977-9800000001', 'is_active' => true]);
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            DoctorSchedule::firstOrCreate(['doctor_id' => $doctor->id, 'weekday' => $weekday, 'starts_at' => '09:00:00'], ['ends_at' => '17:00:00', 'slot_minutes' => 30, 'is_available' => true]);
        }
        foreach ([['Aarav', 'Demo', '+977-9810000001'], ['Nisha', 'Sample', '+977-9810000002'], ['Milan', 'Example', '+977-9810000003']] as [$first, $last, $phone]) {
            Patient::firstOrCreate(['phone' => $phone], ['patient_number' => 'PT-'.strtoupper(Str::random(8)), 'first_name' => $first, 'last_name' => $last, 'gender' => 'Prefer not to say', 'email' => strtolower($first).'@example.test', 'created_by' => $receptionist->id]);
        }
        $appointmentDate = now()->addDays(1)->startOfDay();
        while ($appointmentDate->isWeekend()) { $appointmentDate->addDay(); }
        $patient = Patient::query()->first();
        Appointment::firstOrCreate(['reference' => 'APT-DEMO0001'], ['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'created_by' => $receptionist->id, 'starts_at' => $appointmentDate->copy()->setTime(10, 0), 'ends_at' => $appointmentDate->copy()->setTime(10, 30), 'status' => 'confirmed', 'reason' => 'Routine check']);
        $medicine = Medicine::firstOrCreate(['sku' => 'DEMO-PARA-500'], ['name' => 'Paracetamol 500 mg', 'generic_name' => 'Paracetamol', 'unit' => 'tablet', 'reorder_level' => 10]);
        MedicineBatch::firstOrCreate(['medicine_id' => $medicine->id, 'batch_number' => 'DEMO-BATCH-001'], ['supplier_id' => null, 'expires_on' => now()->addYear()->toDateString(), 'quantity' => 100, 'purchase_price' => 2.00, 'selling_price' => 3.50]);
        foreach (['clinic_name' => 'MediCore Family Clinic', 'currency' => env('CLINIC_CURRENCY', 'NPR'), 'tax_percent' => env('CLINIC_TAX_PERCENT', '0'), 'appointment_duration' => '30', 'phone' => '+977-01-5550101', 'address' => 'Kathmandu, Nepal'] as $key => $value) {
            ClinicSetting::firstOrCreate(['key' => $key], ['value' => (string) $value]);
        }
        // Keep all demo users reachable in local/testing while unused variables remain explicit fixtures.
        unset($admin, $pharmacist);
    }
}
