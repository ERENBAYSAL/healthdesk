<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class LocaleKeysTest extends TestCase
{
    public function test_appointment_messages_exist_in_every_language(): void
    {
        $keys = [
            'flash.invalid_status_change', 'flash.appointment_cannot_cancel', 'flash.booking_invalid_slot',
            'flash.patient_double_booked', 'flash.booking_outside_hours', 'flash.booking_blocked_no_show',
            'flash.waitlist_slot_taken', 'flash.appointment_created',
            'mail.appointment_subject_no_show', 'status.no_show',
        ];

        $missing = [];
        foreach (['tr', 'en', 'de', 'fr', 'ru', 'ar', 'es', 'it', 'zh', 'ja'] as $locale) {
            foreach ($keys as $key) {
                if (! Lang::hasForLocale($key, $locale)) {
                    $missing[] = "{$locale}:{$key}";
                }
            }
        }

        $this->assertSame([], $missing, 'Eksik ceviriler: ' . implode(', ', $missing));
    }
}
