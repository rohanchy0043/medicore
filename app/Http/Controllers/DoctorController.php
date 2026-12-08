<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DoctorController extends Controller
{
    public function index(): View { return view('doctors.index', ['doctors' => Doctor::with(['user', 'specialization', 'schedules'])->withCount('appointments')->latest()->paginate(15)]); }
    public function create(): View { $this->adminsOnly(); return view('doctors.form', ['doctor' => new Doctor(), 'specializations' => Specialization::orderBy('name')->get()]); }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->adminsOnly();
        $data = $this->validateDoctor($request, true);
        $doctor = DB::transaction(function () use ($data): Doctor {
            $role = Role::where('name', 'doctor')->firstOrFail();
            $user = User::create(['role_id' => $role->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password'], 'is_active' => true]);
            $doctor = Doctor::create(['user_id' => $user->id, 'specialization_id' => $data['specialization_id'] ?? null, 'license_number' => $data['license_number'] ?? null, 'qualification' => $data['qualification'] ?? null, 'consultation_fee' => $data['consultation_fee'], 'phone' => $data['phone'] ?? null]);
            $this->saveSchedules($doctor, $data['schedules'] ?? []);
            return $doctor;
        });
        $audit->log($request, 'doctor.created', $doctor);
        return redirect()->route('doctors.index')->with('success', 'Doctor account created.');
    }

    public function edit(Doctor $doctor): View { $this->adminsOnly(); $doctor->load('schedules', 'user'); return view('doctors.form', ['doctor' => $doctor, 'specializations' => Specialization::orderBy('name')->get()]); }

    public function update(Request $request, Doctor $doctor, AuditLogger $audit): RedirectResponse
    {
        $this->adminsOnly();
        $data = $this->validateDoctor($request, false, $doctor);
        DB::transaction(function () use ($data, $doctor): void {
            $doctor->update(['specialization_id' => $data['specialization_id'] ?? null, 'license_number' => $data['license_number'] ?? null, 'qualification' => $data['qualification'] ?? null, 'consultation_fee' => $data['consultation_fee'], 'phone' => $data['phone'] ?? null, 'is_active' => $data['is_active'] ?? false]);
            $doctor->user?->update(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'is_active' => $doctor->is_active]);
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
        return $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$userId],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'min:12'], 'phone' => ['nullable', 'string', 'max:40'],
            'specialization_id' => ['nullable', 'exists:specializations,id'], 'license_number' => ['nullable', 'string', 'max:100', 'unique:doctors,license_number,'.$doctor?->id],
            'qualification' => ['nullable', 'string', 'max:200'], 'consultation_fee' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['sometimes', 'boolean'], 'schedules' => ['sometimes', 'array'], 'schedules.*.weekday' => ['required_with:schedules', 'integer', 'between:1,7'],
            'schedules.*.starts_at' => ['required_with:schedules', 'date_format:H:i'], 'schedules.*.ends_at' => ['required_with:schedules', 'date_format:H:i', 'after:schedules.*.starts_at'],
            'schedules.*.slot_minutes' => ['required_with:schedules', 'integer', 'between:10,120'],
        ]);
    }
    private function saveSchedules(Doctor $doctor, array $schedules): void
    {
        foreach ($schedules as $schedule) { $doctor->schedules()->create([...$schedule, 'is_available' => true]); }
    }
}
