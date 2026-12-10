<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('lessons:send-reminders')->everyTenMinutes()->withoutOverlapping(10)
    ->when(fn (): bool => (bool) config('training.lesson_reminders'));

Schedule::command('reminders:send')->everyTenMinutes()->withoutOverlapping(10);

Schedule::command('vehicles:notify-alerts')->dailyAt('07:00')->withoutOverlapping(30);
