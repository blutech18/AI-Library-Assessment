<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationFulfilled extends Notification
{
    use Queueable;

    public function __construct(public Reservation $reservation)
    {
    }

    /**
     * AC-88: email + database channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->reservation->book->title ?? 'your reserved book';

        return (new MailMessage)
            ->subject('Your reserved book is now available')
            ->greeting('Good news, ' . $notifiable->name . '!')
            ->line("\"{$title}\" is now available for pickup.")
            ->line('Please collect it within 48 hours or the hold will expire.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'reservation_fulfilled',
            'reservation_id' => $this->reservation->id,
            'book_id' => $this->reservation->book_id,
            'book_title' => $this->reservation->book->title ?? null,
            'message' => 'Your reserved book is now available for pickup.',
        ];
    }
}
