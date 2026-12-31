<?php

namespace App\Support;

use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Lang;

class NotificationText
{
    /** Bildirimi gecerli dilde cevirir (web sayfasi ile ayni kural). */
    public static function message(DatabaseNotification $notification): string
    {
        $data = (array) $notification->data;
        $type = (string) ($data['type'] ?? '');
        $params = (array) ($data['params'] ?? []);

        if (isset($params['category_key'])) {
            $key = 'triage.categories.' . $params['category_key'] . '.label';
            $params['category'] = Lang::has($key) ? __($key) : '—';
        }

        $text = Lang::has('notifications.' . $type) ? __('notifications.' . $type, $params) : __('notifications.unknown');

        // Veliye giden bildirimde cocugun adi basta yazar.
        return empty($params['child']) ? $text : $params['child'] . ': ' . $text;
    }
}
