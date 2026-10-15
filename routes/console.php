<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('medicore:send-reminders')->hourly()->withoutOverlapping();
Schedule::command('medicore:send-clinical-alerts')->dailyAt('09:00')->withoutOverlapping();
