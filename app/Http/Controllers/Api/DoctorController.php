<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\Specialization;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DoctorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'receptionist']), 403);
        return DoctorResource::collection(Doctor::with('user', 'specialization', 'schedules')->where('is_active', true)->orderBy('id')->paginate(min(100, $request->integer('per_page', 20))));
    }
    public function show(Request $request, Doctor $doctor): DoctorResource
    {
        abort_unless($request->user()->hasRole(['super_admin', 'doctor', 'receptionist']), 403);
        return new DoctorResource($doctor->load('user', 'specialization', 'schedules'));
    }
    public function store(Request $request, AuditLogger $audit): JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); $data = $this->validated($request, true);
        $doctor = DB::transaction(function () use ($data): Doctor {
            $role = Role::where('name', 'doctor')->firstOrFail();
            $user = User::create(['role_id' => $role->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password'], 'is_active' => true]);
            $doctor = Doctor::create(['user_id' => $user->id, 'specialization_id' => $data['specialization_id'] ?? null, 'qualification' => $data['qualification'] ?? null, 'experience_years' => $data['experience_years'] ?? 0, 'license_number' => $data['license_number'] ?? null, 'consultation_fee' => $data['consultation_fee'], 'phone' => $data['phone'] ?? null]);
            foreach ($data['schedules'] ?? [] as $schedule) { $doctor->schedules()->create([...$schedule, 'is_available' => true]); }
            return $doctor;
        });
        $audit->log($request, 'doctor.created', $doctor); return (new DoctorResource($doctor->load('user', 'specialization', 'schedules')))->response()->setStatusCode(201);
    }
    public function update(Request $request, Doctor $doctor, AuditLogger $audit): DoctorResource
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); $data = $this->validated($request, false, $doctor);
        DB::transaction(function () use ($doctor, $data): void {
            $doctor->update(['specialization_id' => $data['specialization_id'] ?? null, 'qualification' => $data['qualification'] ?? null, 'experience_years' => $data['experience_years'] ?? 0, 'license_number' => $data['license_number'] ?? null, 'consultation_fee' => $data['consultation_fee'], 'phone' => $data['phone'] ?? null, 'is_active' => $data['is_active'] ?? false]);
            $doctor->user?->update(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'is_active' => $doctor->is_active]);
            if (isset($data['schedules'])) { $doctor->schedules()->delete(); foreach ($data['schedules'] as $schedule) { $doctor->schedules()->create([...$schedule, 'is_available' => true]); } }
        });
        $audit->log($request, 'doctor.updated', $doctor); return new DoctorResource($doctor->fresh()->load('user', 'specialization', 'schedules'));
    }
    private function validated(Request $request, bool $creating, ?Doctor $doctor = null): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'unique:users,email,'.$doctor?->user_id], 'password' => [$creating ? 'required' : 'nullable', 'string', 'min:12'], 'phone' => ['nullable', 'string', 'max:40'], 'specialization_id' => ['nullable', 'exists:specializations,id'], 'qualification' => ['nullable', 'string', 'max:200'], 'experience_years' => ['nullable', 'integer', 'between:0,80'], 'license_number' => ['nullable', 'string', 'max:100', 'unique:doctors,license_number,'.$doctor?->id], 'consultation_fee' => ['required', 'numeric', 'min:0'], 'is_active' => ['sometimes', 'boolean'], 'schedules' => ['sometimes', 'array'], 'schedules.*.weekday' => ['required_with:schedules', 'integer', 'between:1,7'], 'schedules.*.starts_at' => ['required_with:schedules', 'date_format:H:i'], 'schedules.*.ends_at' => ['required_with:schedules', 'date_format:H:i', 'after:schedules.*.starts_at'], 'schedules.*.break_starts_at' => ['nullable', 'date_format:H:i'], 'schedules.*.break_ends_at' => ['nullable', 'date_format:H:i'], 'schedules.*.slot_minutes' => ['required_with:schedules', 'integer', 'between:10,120']]);
        foreach ($data['schedules'] ?? [] as $index => $schedule) {
            $breakStart = $schedule['break_starts_at'] ?? null;
            $breakEnd = $schedule['break_ends_at'] ?? null;
            if (($breakStart && ! $breakEnd) || (! $breakStart && $breakEnd) || ($breakStart && ($breakStart <= $schedule['starts_at'] || $breakEnd >= $schedule['ends_at'] || $breakEnd <= $breakStart))) {
                throw \Illuminate\Validation\ValidationException::withMessages(["schedules.{$index}.break_starts_at" => 'Break times must be paired and inside working hours.']);
            }
        }
        return $data;
    }
}
