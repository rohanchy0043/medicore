<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function availableSlots(Doctor $doctor, string $date, ?int $exceptAppointmentId = null): array
    {
        $day = CarbonImmutable::parse($date)->startOfDay();
        $schedule = $doctor->schedules()->where('weekday', $day->isoWeekday())->where('is_available', true)->first();
        if (! $doctor->is_active || ! $schedule) { return []; }
        $slotMinutes = (int) $schedule->slot_minutes;
        $shiftStart = CarbonImmutable::parse($day->toDateString().' '.$schedule->starts_at);
        $shiftEnd = CarbonImmutable::parse($day->toDateString().' '.$schedule->ends_at);
        $appointments = Appointment::query()->where('doctor_id', $doctor->id)->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->whereDate('starts_at', $day->toDateString())->when($exceptAppointmentId, fn ($q) => $q->where('id', '<>', $exceptAppointmentId))
            ->get(['starts_at', 'ends_at']);
        $slots = [];
        for ($start = $shiftStart; $start->addMinutes($slotMinutes)->lte($shiftEnd); $start = $start->addMinutes($slotMinutes)) {
            $end = $start->addMinutes($slotMinutes);
            if ($start->lte(now())) { continue; }
            if ($schedule->break_starts_at && $schedule->break_ends_at) {
                $breakStart = CarbonImmutable::parse($day->toDateString().' '.$schedule->break_starts_at);
                $breakEnd = CarbonImmutable::parse($day->toDateString().' '.$schedule->break_ends_at);
                if ($start->lt($breakEnd) && $end->gt($breakStart)) { continue; }
            }
            if ($appointments->contains(fn ($appointment) => $start->lt($appointment->ends_at) && $end->gt($appointment->starts_at))) { continue; }
            $slots[] = ['value' => $start->format('H:i'), 'label' => $start->format('g:i A'), 'ends_at' => $end->format('H:i')];
        }
        return $slots;
    }

    public function create(array $data, int $userId): Appointment
    {
        return DB::transaction(function () use ($data, $userId): Appointment {
            $doctor = Doctor::query()->whereKey($data['doctor_id'])->lockForUpdate()->firstOrFail();
            abort_unless($doctor->is_active, 422, 'This doctor is not accepting appointments.');
            Patient::query()->whereKey($data['patient_id'])->firstOrFail();

            $start = CarbonImmutable::parse($data['starts_at']);
            $weekday = $start->isoWeekday();
            $schedule = $doctor->schedules()->where('weekday', $weekday)->where('is_available', true)->get()
                ->first(fn ($row) => $start->format('H:i:s') >= $row->starts_at && $start->format('H:i:s') < $row->ends_at);
            if (! $schedule) {
                throw ValidationException::withMessages(['starts_at' => 'The selected time is outside this doctor’s working hours.']);
            }

            $end = $start->addMinutes((int) $schedule->slot_minutes);
            $scheduleEnd = CarbonImmutable::parse($start->toDateString().' '.$schedule->ends_at);
            $scheduleStart = CarbonImmutable::parse($start->toDateString().' '.$schedule->starts_at);
            $offsetMinutes = ($start->hour * 60 + $start->minute) - ($scheduleStart->hour * 60 + $scheduleStart->minute);
            if ($start->lt(now()) || $end->gt($scheduleEnd) || $start->second !== 0 || $offsetMinutes % (int) $schedule->slot_minutes !== 0) {
                throw ValidationException::withMessages(['starts_at' => 'Select a future appointment slot within the doctor’s schedule.']);
            }
            if ($this->overlapsBreak($schedule, $start, $end)) { throw ValidationException::withMessages(['starts_at' => 'The selected time overlaps this doctor’s break.']); }

            $overlap = Appointment::query()->where('doctor_id', $doctor->id)->whereIn('status', Appointment::ACTIVE_STATUSES)
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
            if ($overlap) {
                throw ValidationException::withMessages(['starts_at' => 'That doctor already has an appointment during this time.']);
            }

            return Appointment::create([
                'reference' => 'APT-'.strtoupper(Str::random(8)), 'patient_id' => $data['patient_id'], 'doctor_id' => $doctor->id,
                'created_by' => $userId, 'starts_at' => $start, 'ends_at' => $end, 'status' => 'scheduled',
                'reason' => $data['reason'] ?? null, 'notes' => $data['notes'] ?? null,
            ]);
        }, 3);
    }

    public function changeStatus(Appointment $appointment, string $status): Appointment
    {
        $allowed = [
            'scheduled' => ['confirmed', 'cancelled', 'no_show'], 'confirmed' => ['checked_in', 'cancelled', 'no_show'],
            'checked_in' => ['in_consultation', 'cancelled'], 'in_consultation' => ['completed'],
            'completed' => [], 'cancelled' => [], 'no_show' => [],
        ];
        if (! in_array($status, $allowed[$appointment->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => 'That appointment status change is not allowed.']);
        }
        $appointment->update(['status' => $status]);
        return $appointment->refresh();
    }

    public function reschedule(Appointment $appointment, array $data): Appointment
    {
        return DB::transaction(function () use ($appointment, $data): Appointment {
            $locked = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['scheduled', 'confirmed'], true)) {
                throw ValidationException::withMessages(['appointment' => 'Only scheduled or confirmed appointments can be rescheduled.']);
            }
            $doctor = Doctor::query()->whereKey($data['doctor_id'])->lockForUpdate()->firstOrFail();
            $start = CarbonImmutable::parse($data['starts_at']);
            $schedule = $doctor->schedules()->where('weekday', $start->isoWeekday())->where('is_available', true)->get()
                ->first(fn ($row) => $start->format('H:i:s') >= $row->starts_at && $start->format('H:i:s') < $row->ends_at);
            if (! $doctor->is_active || ! $schedule) {
                throw ValidationException::withMessages(['starts_at' => 'The selected doctor is unavailable at this time.']);
            }
            $end = $start->addMinutes((int) $schedule->slot_minutes);
            $scheduleEnd = CarbonImmutable::parse($start->toDateString().' '.$schedule->ends_at);
            $scheduleStart = CarbonImmutable::parse($start->toDateString().' '.$schedule->starts_at);
            $offsetMinutes = ($start->hour * 60 + $start->minute) - ($scheduleStart->hour * 60 + $scheduleStart->minute);
            if ($start->lt(now()) || $end->gt($scheduleEnd) || $start->second !== 0 || $offsetMinutes % (int) $schedule->slot_minutes !== 0) {
                throw ValidationException::withMessages(['starts_at' => 'Select a future slot within the doctor’s working hours.']);
            }
            if ($this->overlapsBreak($schedule, $start, $end)) { throw ValidationException::withMessages(['starts_at' => 'The selected time overlaps this doctor’s break.']); }
            $conflict = Appointment::query()->where('doctor_id', $doctor->id)->where('id', '<>', $locked->id)->whereIn('status', Appointment::ACTIVE_STATUSES)
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists();
            if ($conflict) { throw ValidationException::withMessages(['starts_at' => 'That doctor already has an appointment during this time.']); }
            $locked->update(['patient_id' => $data['patient_id'], 'doctor_id' => $doctor->id, 'starts_at' => $start, 'ends_at' => $end, 'reason' => $data['reason'] ?? null, 'notes' => $data['notes'] ?? null]);
            return $locked->refresh();
        }, 3);
    }

    private function overlapsBreak(object $schedule, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        if (! $schedule->break_starts_at || ! $schedule->break_ends_at) { return false; }
        $breakStart = CarbonImmutable::parse($start->toDateString().' '.$schedule->break_starts_at);
        $breakEnd = CarbonImmutable::parse($start->toDateString().' '.$schedule->break_ends_at);
        return $start->lt($breakEnd) && $end->gt($breakStart);
    }
}
