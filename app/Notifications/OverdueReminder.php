<?php

namespace App\Notifications;

use App\Models\Borrow;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OverdueReminder extends Notification
{
    use Queueable;

    public function __construct(public Borrow $borrow)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->borrow->book->title ?? 'a borrowed book';

        return (new MailMessage)
            ->subject('Overdue book reminder')
            ->greeting('Hello ' . $notifiable->name)
            ->line("\"{$title}\" is overdue.")
            ->line('Due date was ' . optional($this->borrow->due_date)->toFormattedDateString() . '.')
            ->line('A fine of ' . library_money(app(\App\Services\LibrarySettings::class)->finePerDay()) . ' per day applies until it is returned.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'overdue_reminder',
            'borrow_id' => $this->borrow->id,
            'book_id' => $this->borrow->book_id,
            'book_title' => $this->borrow->book->title ?? null,
            'due_date' => optional($this->borrow->due_date)->toDateString(),
            'message' => 'You have an overdue book. Please return it to avoid further fines.',
        ];
    }
}
