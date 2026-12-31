<?php

return [
    // ISO gun numaralari: 1=Pazartesi ... 5=Cuma (Carbon dayOfWeekIso ile uyumlu)
    'open_days' => [1, 2, 3, 4, 5],
    'start_time' => '08:00',
    'end_time' => '18:00',
    'slot_minutes' => 30,

    // Bekleme listesi teklifi, bildirimden sonra bu kadar saat gecerlidir (randevu saatinden once biter).
    'waitlist_offer_hours' => 6,

    // Klinik saat dilimi: uygulama saat dilimiyle ayni olmalidir (ClinicTimezoneTest korur).
    'timezone' => env('APP_TIMEZONE', 'Europe/Istanbul'),
];
