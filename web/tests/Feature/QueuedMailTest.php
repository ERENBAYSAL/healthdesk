<?php

namespace Tests\Feature;

use App\Mail\AppointmentReminderMail;
use App\Mail\AppointmentStatusMail;
use App\Mail\InvoiceCreatedMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\WaitlistSlotMail;
use App\Mail\WelcomeMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesClinicData;
use Tests\TestCase;

class QueuedMailTest extends TestCase
{
    use CreatesClinicData, RefreshDatabase;

    private function delivered(): int
    {
        return app('mail.manager')->mailer('array')->getSymfonyTransport()->messages()->count();
    }

    public function test_every_mailable_is_queueable_with_retries(): void
    {
        $classes = [
            AppointmentReminderMail::class,
            AppointmentStatusMail::class,
            InvoiceCreatedMail::class,
            PaymentReceivedMail::class,
            WaitlistSlotMail::class,
            WelcomeMail::class,
        ];

        foreach ($classes as $class) {
            $this->assertTrue(is_subclass_of($class, ShouldQueue::class), "{$class} ShouldQueue uygulamali");
            $this->assertSame(3, (new \ReflectionClass($class))->getProperty('tries')->getDefaultValue(), $class);
        }
    }

    public function test_the_language_is_captured_when_the_mailable_is_created(): void
    {
        $user = $this->makeUser('patient');

        app()->setLocale('en');
        $mailable = new WelcomeMail($user);
        app()->setLocale('tr');

        $this->assertSame('en', $mailable->locale);
    }

    public function test_with_the_sync_driver_mail_is_delivered_immediately(): void
    {
        config(['queue.default' => 'sync']);
        $user = $this->makeUser('patient');

        Mail::to($user->email)->send(new WelcomeMail($user));

        $this->assertSame(1, $this->delivered());
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_with_the_database_driver_the_mail_is_queued_together_with_its_language(): void
    {
        config(['queue.default' => 'database']);
        $user = $this->makeUser('patient');

        app()->setLocale('en');
        Mail::to($user->email)->send(new WelcomeMail($user));
        app()->setLocale('tr');

        $this->assertSame(0, $this->delivered(), 'Kuyruktaki e-posta henuz teslim edilmemeli');
        $this->assertSame(1, DB::table('jobs')->count());

        $payload = json_decode((string) DB::table('jobs')->value('payload'), true);
        $command = unserialize($payload['data']['command']);

        $this->assertSame('en', $command->mailable->locale);
    }

    public function test_the_queue_worker_delivers_the_queued_mail(): void
    {
        config(['queue.default' => 'database']);
        $user = $this->makeUser('patient');
        Mail::to($user->email)->send(new WelcomeMail($user));

        Artisan::call('queue:work', ['--once' => true, '--tries' => 1]);

        $this->assertSame(1, $this->delivered());
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(0, DB::table('failed_jobs')->count());
    }
}
