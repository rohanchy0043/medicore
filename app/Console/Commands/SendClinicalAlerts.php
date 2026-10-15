<?php

namespace App\Console\Commands;

use App\Models\ClinicSetting;
use App\Models\Consultation;
use App\Models\MedicineBatch;
use App\Models\User;
use App\Notifications\FollowUpReminderNotification;
use App\Notifications\MedicineExpiryNotification;
use Illuminate\Console\Command;

class SendClinicalAlerts extends Command
{
    protected $signature = 'medicore:send-clinical-alerts';
    protected $description = 'Send follow-up and pharmacy expiry alerts.';

    public function handle(): int
    {
        if (filter_var(ClinicSetting::valueFor('follow_up_notifications', '1'), FILTER_VALIDATE_BOOL)) {
            Consultation::with('patient')->whereDate('follow_up_date', today()->addDay())->whereNull('follow_up_reminded_at')->chunkById(100, function ($consultations): void {
                foreach ($consultations as $consultation) {
                    $consultation->patient->notify(new FollowUpReminderNotification($consultation));
                    $consultation->update(['follow_up_reminded_at' => now()]);
                }
            });
        }

        if (filter_var(ClinicSetting::valueFor('medicine_expiry_notifications', '1'), FILTER_VALIDATE_BOOL)) {
            $recipients = User::where('is_active', true)->whereHas('role', fn ($query) => $query->whereIn('name', ['super_admin', 'pharmacist']))->get();
            if ($recipients->isNotEmpty()) {
                MedicineBatch::with('medicine')->where('quantity', '>', 0)->whereDate('expires_on', '<=', today()->addDays(30))->whereNull('expiry_alert_sent_at')->chunkById(100, function ($batches) use ($recipients): void {
                    foreach ($batches as $batch) {
                        $recipients->each->notify(new MedicineExpiryNotification($batch));
                        $batch->update(['expiry_alert_sent_at' => now()]);
                    }
                });
            }
        }

        $this->info('Clinical alerts processed.');
        return self::SUCCESS;
    }
}
