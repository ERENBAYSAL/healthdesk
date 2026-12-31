<?php

return [
    // Okunmus bildirimler bu kadar gun sonra silinir; okunmamislar daha uzun tutulur.
    'notifications_read_days' => (int) env('PRUNE_NOTIFICATIONS_READ_DAYS', 90),
    'notifications_unread_days' => (int) env('PRUNE_NOTIFICATIONS_UNREAD_DAYS', 365),

    // Denetim kayitlari bu kadar gun saklanir.
    'audit_days' => (int) env('PRUNE_AUDIT_DAYS', 365),

    // Yedekler hasta verisi icerir: bu klasoru ozel tutun ve depoya almayin.
    'backup_path' => env('BACKUP_PATH', storage_path('app/backups')),
    'backup_keep' => (int) env('BACKUP_KEEP', 7),
];
