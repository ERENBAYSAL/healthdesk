<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class AppNotification extends Notification
{
    /**
     * Metin degil tur ve parametreler saklanir; ceviri sayfa acilirken kullanicinin dilinde yapilir.
     *
     * @param  array<string, scalar|null>  $params
     */
    public function __construct(
        public string $type,
        public array $params = [],
        public ?string $url = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return ['type' => $this->type, 'params' => $this->params, 'url' => $this->url];
    }
}
