<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // PDF'e yazi tipinin yalnizca kullanilan harfleri konur; dosya kuculur.
        config(['dompdf.options.enable_font_subsetting' => true]);

        // Arka plana atilan is, onu baslatan kisinin dilinde calisir (e-postalar).
        Queue::createPayloadUsing(fn () => ['locale' => app()->getLocale()]);
        Queue::before(function (JobProcessing $event) {
            if (! $event->job instanceof SyncJob) {
                app()->setLocale($event->job->payload()['locale'] ?? config('app.locale'));
            }
        });

        VerifyEmail::toMailUsing(function ($notifiable, $url) {
            return (new MailMessage)
                ->subject(__('mail.verify_subject'))
                ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
                ->line(__('mail.verify_body'))
                ->action(__('mail.verify_button'), $url)
                ->line(__('mail.verify_expire'))
                ->salutation(__('mail.salutation'));
        });

        // Kimligi dogrulanmis API istekleri: kullanici basina dakikada 120 istek.
        RateLimiter::for('api-user', fn (Request $request) => Limit::perMinute(120)->by((string) ($request->user()?->id ?: $request->ip())));

        Password::defaults(function () {
            return Password::min(8)->mixedCase()->numbers();
        });
    }
}
