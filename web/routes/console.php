<?php

use App\Support\SystemHealth;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('appointments:send-reminders')->hourly();
Schedule::command('appointments:ask-attendance')->hourly()->between('9:00', '21:59');
Schedule::command('medications:remind')->everyFiveMinutes();
Schedule::command('waitlist:expire')->everyTenMinutes();
Schedule::command('healthdesk:prune')->dailyAt('03:15');
Schedule::command('healthdesk:backup')->dailyAt('03:30');

// Sistem Durumu sayfasi zamanlayicinin calistigini bu izden anlar.
Schedule::call(fn () => Cache::put(SystemHealth::HEARTBEAT, now()->getTimestamp(), now()->addDay()))->everyMinute()->name('healthdesk:heartbeat');

// E-postalar arka planda gonderilir. Surekli calisan bir isci (Docker'daki gibi) varsa QUEUE_VIA_SCHEDULER=false yapilir.
if (config('queue.via_scheduler')) {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3 --backoff=60')->everyMinute()->withoutOverlapping(5)->runInBackground();
}
