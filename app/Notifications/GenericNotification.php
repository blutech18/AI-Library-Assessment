<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GenericNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $message,
        public ?string $bookTitle = null,
        public ?string $url = null,
        public ?string $type = 'generic',
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => $this->type,
            'message'    => $this->message,
            'book_title' => $this->bookTitle,
            'url'        => $this->url,
        ];
    }
}
