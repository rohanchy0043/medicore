<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Patient;
use App\Policies\AppointmentPolicy;
use App\Policies\ConsultationPolicy;
use App\Policies\PatientPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Foundation\Http\Events\RequestHandled::class, static function ($event): void {
            if ($event->request->user() || $event->request->is('login', 'register', 'forgot-password', 'reset-password/*', 'verify-email*', 'email/verify*', 'invitations/*', 'invite/*', 'dashboard', 'dashboard/*')) {
                $event->response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            }
        });
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::policy(Consultation::class, ConsultationPolicy::class);
        Gate::before(fn ($user, string $ability) => $user->hasRole('super_admin') ? true : null);
    }
}
