<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentUpdatedNotification;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'medicore:send-reminders';
    protected $description = 'Send local mail/database reminders for appointments scheduled in the next day.';

    public function handle(): int
    {
        Appointment::with('patient')->whereIn('status', ['scheduled', 'confirmed'])
            ->whereBetween('starts_at', [now()->addHours(23), now()->addHours(25)])
            ->whereNull('reminder_sent_at')->chunkById(100, function ($appointments): void {
                foreach ($appointments as $appointment) {
                    $appointment->patient->notify(new AppointmentUpdatedNotification($appointment, 'This is a reminder for your upcoming clinic appointment.'));
                    $appointment->update(['reminder_sent_at' => now()]);
                }
            });
        $this->info('Appointment reminders processed.');
        return self::SUCCESS;
    }
}
