<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\ClinicSetting;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(): View { return view('doctors.index', ['doctors' => Doctor::with(['user', 'specialization', 'schedules'])->withCount('appointments')->latest()->paginate(15)]); }
    public function create(): View { $this->adminsOnly(); return view('doctors.form', ['doctor' => new Doctor(), 'specializations' => Specialization::orderBy('name')->get(), 'defaultSlotMinutes' => (int) ClinicSetting::valueFor('appointment_duration', 30)]); }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->adminsOnly();
        $data = $this->validateDoctor($request, true);
        $photo = $data['profile_photo'] ?? null;
        unset($data['profile_photo']);
        $doctor = DB::transaction(function () use ($data, $photo): Doctor {
            $role = Role::where('name', 'doctor')->firstOrFail();
            $user = User::create(['role_id' => $role->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'profile_photo_path' => $photo?->store('profiles', 'public'), 'password' => $data['password'], 'is_active' => true]);
            $doctor = Doctor::create(['user_id' => $user->id, 'specialization_id' => $data['specialization_id'] ?? null, 'license_number' => $data['license_number'] ?? null, 'qualification' => $data['qualification'] ?? null, 'experience_years' => $data['experience_years'] ?? 0, 'consultation_fee' => $data['consultation_fee'], 'phone' => $data['phone'] ?? null]);
            $this->saveSchedules($doctor, $data['schedules'] ?? []);
            return $doctor;
        });
        $audit->log($request, 'doctor.created', $doctor);
        return redirect()->route('doctors.index')->with('success', 'Doctor account created.');
    }

    public function edit(Doctor $doctor): View { $this->adminsOnly(); $doctor->load('schedules', 'user'); return view('doctors.form', ['doctor' => $doctor, 'specializations' => Specialization::orderBy('name')->get(), 'defaultSlotMinutes' => (int) ClinicSetting::valueFor('appointment_duration', 30)]); }

    public function update(Request $request, Doctor $doctor, AuditLogger $audit): RedirectResponse
    {
        $this->adminsOnly();
        $data = $this->validateDoctor($request, false, $doctor);
        $photo = $data['profile_photo'] ?? null;
        unset($data['profile_photo']);
        DB::transaction(function () use ($data, $doctor, $photo): void {
            $doctor->update(['specialization_id' => $data['specialization_id'] ?? null, 'license_number' => $data['license_number'] ?? null, 'qualification' => $data['qualification'] ?? null, 'experience_years' => $data['experience_years'] ?? 0, 'consultation_fee' => $data['consultation_fee'], 'phone' => $data['phone'] ?? null, 'is_active' => $data['is_active'] ?? false]);
            $userData = ['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'is_active' => $doctor->is_active];
            if ($photo) {
                if ($doctor->user?->profile_photo_path) { Storage::disk('public')->delete($doctor->user->profile_photo_path); }
                $userData['profile_photo_path'] = $photo->store('profiles', 'public');
            }
            $doctor->user?->update($userData);
            if (isset($data['schedules'])) { $doctor->schedules()->delete(); $this->saveSchedules($doctor, $data['schedules']); }
        });
        $audit->log($request, 'doctor.updated', $doctor);
        return redirect()->route('doctors.index')->with('success', 'Doctor profile updated.');
    }

    private function adminsOnly(): void { abort_unless(request()->user()->hasRole('super_admin'), 403); }
    private function validateDoctor(Request $request, bool $creating, ?Doctor $doctor = null): array
    {
        if ($request->has('schedules')) {
            $enabledSchedules = collect($request->input('schedules', []))->filter(fn ($row) => isset($row['weekday']))->all();
            $request->merge(['schedules' => $enabledSchedules]);
        }
        $userId = $doctor?->user_id;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$userId],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'min:12'], 'phone' => ['nullable', 'string', 'max:40'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'specialization_id' => ['nullable', 'exists:specializations,id'], 'license_number' => ['nullable', 'string', 'max:100', 'unique:doctors,license_number,'.$doctor?->id],
            'qualification' => ['nullable', 'string', 'max:200'], 'experience_years' => ['nullable', 'integer', 'between:0,80'], 'consultation_fee' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['sometimes', 'boolean'], 'schedules' => ['sometimes', 'array'], 'schedules.*.weekday' => ['required_with:schedules', 'integer', 'between:1,7'],
            'schedules.*.starts_at' => ['required_with:schedules', 'date_format:H:i'], 'schedules.*.ends_at' => ['required_with:schedules', 'date_format:H:i', 'after:schedules.*.starts_at'],
            'schedules.*.break_starts_at' => ['nullable', 'date_format:H:i'], 'schedules.*.break_ends_at' => ['nullable', 'date_format:H:i'],
            'schedules.*.slot_minutes' => ['required_with:schedules', 'integer', 'between:10,120'],
        ]);
        foreach ($request->input('schedules', []) as $day => $schedule) {
            if (! isset($schedule['weekday'])) { continue; }
            $breakStart = $schedule['break_starts_at'] ?? null; $breakEnd = $schedule['break_ends_at'] ?? null;
            if (($breakStart && ! $breakEnd) || (! $breakStart && $breakEnd) || ($breakStart && ($breakStart <= $schedule['starts_at'] || $breakEnd >= $schedule['ends_at'] || $breakEnd <= $breakStart))) {
                throw \Illuminate\Validation\ValidationException::withMessages(["schedules.{$day}.break_starts_at" => 'Enter a break fully inside the working hours, with both start and end times.']);
            }
        }
        return $data;
    }
    private function saveSchedules(Doctor $doctor, array $schedules): void
    {
        foreach ($schedules as $schedule) { $doctor->schedules()->create([...$schedule, 'is_available' => true]); }
    }
}
