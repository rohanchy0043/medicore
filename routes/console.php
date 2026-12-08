<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('medicore:send-reminders')->hourly()->withoutOverlapping();
