<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('lessons:send-reminders')->everyTenMinutes()->withoutOverlapping(10)
    ->when(fn (): bool => (bool) config('training.lesson_reminders'));

Schedule::command('reminders:send')->everyTenMinutes()->withoutOverlapping(10);

// Podsjetnik za otvorene rucne naloge za uplatu pretplate (docs/PAYMENTS.md); najvise jednom dnevno po nalogu.
Schedule::command('payments:remind-subscriptions')->dailyAt('09:00')->withoutOverlapping(30);

Schedule::command('plans:expire-trials')->dailyAt('02:30')->withoutOverlapping(30);

Schedule::command('accounts:process-erasures')->dailyAt('03:10')->withoutOverlapping(30);

Schedule::command('retention:review')->weeklyOn(1, '04:00')->withoutOverlapping(30);

Schedule::command('vehicles:notify-alerts')->dailyAt('07:00')->withoutOverlapping(30);

Schedule::command('demo:prune')->dailyAt('03:40')->withoutOverlapping(30);

Schedule::command('deadlines:notify')->dailyAt('07:10')->withoutOverlapping(30);

Schedule::command('instructors:notify-risk')->weeklyOn(1, '07:30')->withoutOverlapping(30);

// Fiskalizacija (OFS, Republika Srpska): slanje dospjelih zahtjeva i razrjesavanje nepoznatog ishoda. Komande ne rade nista dok je platformski prekidac
// fiscalization.jurisdictions.ba-srp.enabled iskljucen.
Schedule::command('fiscal:process')->everyMinute()->withoutOverlapping(10);
Schedule::command('fiscal:reconcile')->everyFiveMinutes()->withoutOverlapping(10);
