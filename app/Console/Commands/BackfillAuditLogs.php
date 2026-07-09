<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\BookReport;
use App\Models\BookStock;
use App\Models\Borrow;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\FineAdjustment;
use App\Models\FinePayment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class BackfillAuditLogs extends Command
{
    protected $signature = 'audit:backfill {--fresh : Delete existing audit logs before importing history}';

    protected $description = 'Backfill audit logs from existing library history tables.';

    private int $created = 0;

    public function handle(): int
    {
        if (! Schema::hasTable('audit_logs')) {
            $this->error('The audit_logs table does not exist. Run migrations first.');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            AuditLog::query()->delete();
        }

        $this->backfillBorrows();
        $this->backfillReservations();
        $this->backfillFinePayments();
        $this->backfillFineAdjustments();
        $this->backfillReviews();
        $this->backfillBookStocks();
        $this->backfillBookReports();
        $this->backfillChat();

        $this->info("Backfilled {$this->created} audit log entr" . ($this->created === 1 ? 'y' : 'ies') . '.');

        return self::SUCCESS;
    }

    private function backfillBorrows(): void
    {
        Borrow::with(['book', 'member.user'])->chunkById(100, function ($borrows): void {
            foreach ($borrows as $borrow) {
                $this->write(
                    'borrowed',
                    'Borrowing',
                    $borrow,
                    $borrow->member?->user,
                    "Borrowed '{$this->bookTitle($borrow)}' for {$this->memberName($borrow)}.",
                    [
                        'book_id' => $borrow->book_id,
                        'member_id' => $borrow->member_id,
                        'borrowed_at' => optional($borrow->borrowed_at)->toDateTimeString(),
                        'due_date' => optional($borrow->due_date)->toDateTimeString(),
                        'status' => $borrow->status,
                        'fine_amount' => (float) $borrow->fine_amount,
                    ],
                    $borrow->borrowed_at ?? $borrow->created_at
                );

                if ($borrow->returned_at || $borrow->status === Borrow::STATUS_RETURNED) {
                    $this->write(
                        'returned',
                        'Borrowing',
                        $borrow,
                        null,
                        "Returned '{$this->bookTitle($borrow)}' from {$this->memberName($borrow)}.",
                        [
                            'returned_at' => optional($borrow->returned_at)->toDateTimeString(),
                            'status' => $borrow->status,
                            'fine_amount' => (float) $borrow->fine_amount,
                        ],
                        $borrow->returned_at ?? $borrow->updated_at
                    );
                } elseif (in_array($borrow->status, [Borrow::STATUS_OVERDUE, Borrow::STATUS_UNRETURNED, Borrow::STATUS_LOST], true)) {
                    $this->write(
                        'marked_overdue',
                        'Borrowing',
                        $borrow,
                        null,
                        "Marked '{$this->bookTitle($borrow)}' as {$borrow->status} for {$this->memberName($borrow)}.",
                        ['status' => $borrow->status, 'fine_amount' => (float) $borrow->fine_amount],
                        $borrow->updated_at,
                        'warning'
                    );
                }
            }
        });
    }

    private function backfillReservations(): void
    {
        Reservation::with(['book', 'member.user', 'approver'])->chunkById(100, function ($reservations): void {
            foreach ($reservations as $reservation) {
                $this->write(
                    'reserved',
                    'Reservations',
                    $reservation,
                    $reservation->member?->user,
                    "Reservation requested for '{$this->bookTitle($reservation)}' by {$this->memberName($reservation)}.",
                    [
                        'book_id' => $reservation->book_id,
                        'member_id' => $reservation->member_id,
                        'reserved_at' => optional($reservation->reserved_at)->toDateTimeString(),
                        'expires_at' => optional($reservation->expires_at)->toDateTimeString(),
                        'status' => $reservation->status,
                    ],
                    $reservation->reserved_at ?? $reservation->created_at
                );

                if ($reservation->status === Reservation::STATUS_BORROWED) {
                    $this->write(
                        'approved',
                        'Reservations',
                        $reservation,
                        $reservation->approver,
                        "Reservation approved and issued for '{$this->bookTitle($reservation)}' to {$this->memberName($reservation)}.",
                        ['status' => $reservation->status, 'approved_at' => optional($reservation->approved_at)->toDateTimeString()],
                        $reservation->approved_at ?? $reservation->updated_at
                    );
                } elseif ($reservation->status === Reservation::STATUS_CANCELLED) {
                    $this->write(
                        'cancelled',
                        'Reservations',
                        $reservation,
                        $reservation->approver,
                        "Reservation cancelled for '{$this->bookTitle($reservation)}' by {$this->memberName($reservation)}.",
                        ['status' => $reservation->status],
                        $reservation->updated_at,
                        'warning'
                    );
                }
            }
        });
    }

    private function backfillFinePayments(): void
    {
        FinePayment::with(['member.user', 'recordedBy'])->chunkById(100, function ($payments): void {
            foreach ($payments as $payment) {
                $this->write(
                    'payment_recorded',
                    'Payments',
                    $payment,
                    $payment->recordedBy,
                    'Fine payment recorded for ' . $this->memberName($payment) . ' amounting to ' . library_money((float) $payment->amount) . '.',
                    ['amount' => (float) $payment->amount, 'paid_at' => optional($payment->paid_at)->toDateTimeString(), 'notes' => $payment->notes],
                    $payment->paid_at ?? $payment->created_at
                );
            }
        });
    }

    private function backfillFineAdjustments(): void
    {
        FineAdjustment::with(['member.user', 'recordedBy'])->chunkById(100, function ($adjustments): void {
            foreach ($adjustments as $adjustment) {
                $this->write(
                    'fine_adjusted',
                    'Payments',
                    $adjustment,
                    $adjustment->recordedBy,
                    'Fine ' . $adjustment->type . ' recorded for ' . $this->memberName($adjustment) . ' amounting to ' . library_money((float) $adjustment->amount) . '.',
                    ['type' => $adjustment->type, 'amount' => (float) $adjustment->amount, 'reason' => $adjustment->reason],
                    $adjustment->adjusted_at ?? $adjustment->created_at,
                    $adjustment->type === FineAdjustment::TYPE_CHARGE ? 'warning' : 'success'
                );
            }
        });
    }

    private function backfillReviews(): void
    {
        Review::with(['book', 'member.user'])->chunkById(100, function ($reviews): void {
            foreach ($reviews as $review) {
                $this->write(
                    'reviewed',
                    'Reviews',
                    $review,
                    $review->member?->user,
                    "Review added for '{$this->bookTitle($review)}' by {$this->memberName($review)}.",
                    ['rating' => $review->rating, 'comment' => $review->comment],
                    $review->created_at
                );
            }
        });
    }

    private function backfillBookStocks(): void
    {
        BookStock::with('book')->chunkById(100, function ($stocks): void {
            foreach ($stocks as $stock) {
                $this->write(
                    'created',
                    'Stock',
                    $stock,
                    null,
                    ucfirst($stock->status) . " stock record for '{$this->bookTitle($stock)}' ({$stock->quantity} copies).",
                    ['quantity' => $stock->quantity, 'status' => $stock->status, 'expected_date' => optional($stock->expected_date)->toDateString(), 'received_date' => optional($stock->received_date)->toDateString()],
                    $stock->created_at,
                    $stock->status === BookStock::STATUS_OVERDUE ? 'warning' : 'success'
                );
            }
        });
    }

    private function backfillBookReports(): void
    {
        BookReport::with(['book', 'user'])->chunkById(100, function ($reports): void {
            foreach ($reports as $report) {
                $this->write(
                    'created',
                    'Reports',
                    $report,
                    $report->user,
                    "Book report submitted for '{$this->bookTitle($report)}'.",
                    ['reason' => $report->reason, 'details' => $report->details],
                    $report->created_at,
                    'warning'
                );
            }
        });
    }

    private function backfillChat(): void
    {
        ChatThread::with(['member.user', 'assignedStaff'])->chunkById(100, function ($threads): void {
            foreach ($threads as $thread) {
                $this->write(
                    'chat_opened',
                    'Chat',
                    $thread,
                    $thread->member?->user,
                    "Chat opened: {$thread->subject}.",
                    ['subject' => $thread->subject, 'category' => $thread->category, 'status' => $thread->status],
                    $thread->created_at
                );

                if ($thread->status === ChatThread::STATUS_CLOSED || $thread->closed_at) {
                    $this->write(
                        'chat_closed',
                        'Chat',
                        $thread,
                        $thread->assignedStaff,
                        "Chat closed: {$thread->subject}.",
                        ['status' => $thread->status, 'closed_at' => optional($thread->closed_at)->toDateTimeString()],
                        $thread->closed_at ?? $thread->updated_at
                    );
                }
            }
        });

        ChatMessage::with(['thread', 'sender'])->chunkById(100, function ($messages): void {
            foreach ($messages as $message) {
                $this->write(
                    'message_sent',
                    'Chat',
                    $message,
                    $message->sender,
                    'Chat message sent in: ' . ($message->thread->subject ?? 'Library chat') . '.',
                    ['body' => $message->body, 'chat_thread_id' => $message->chat_thread_id],
                    $message->created_at
                );
            }
        });
    }

    private function write(
        string $eventType,
        string $module,
        Model $target,
        ?User $actor,
        string $description,
        array $newValues,
        mixed $createdAt,
        string $status = 'success'
    ): void {
        $exists = AuditLog::query()
            ->where('event_type', $eventType)
            ->where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->exists();

        if ($exists) {
            return;
        }

        AuditLog::create([
            'event_type' => $eventType,
            'module' => $module,
            'actor_id' => $actor?->id,
            'actor_name_snapshot' => $actor?->name ?? 'System',
            'actor_role_snapshot' => $actor?->role ?? 'system',
            'target_type' => $target::class,
            'target_id' => $target->getKey(),
            'target_label' => $this->labelFor($target),
            'description' => $description,
            'new_values' => $newValues,
            'status' => $status,
            'created_at' => Carbon::parse($createdAt ?? now()),
        ]);

        $this->created++;
    }

    private function labelFor(Model $model): string
    {
        if ($model instanceof Borrow || $model instanceof Reservation) {
            return $this->bookTitle($model) . ' - ' . $this->memberName($model);
        }

        if ($model instanceof FinePayment || $model instanceof FineAdjustment) {
            return class_basename($model) . ' - ' . $this->memberName($model);
        }

        if ($model instanceof Review || $model instanceof BookReport || $model instanceof BookStock) {
            return $this->bookTitle($model);
        }

        if ($model instanceof ChatThread) {
            return $model->subject;
        }

        if ($model instanceof ChatMessage) {
            return 'Message #' . $model->id;
        }

        return class_basename($model) . ' #' . $model->getKey();
    }

    private function bookTitle(Model $model): string
    {
        return (string) ($model->book->title ?? 'Untitled');
    }

    private function memberName(Model $model): string
    {
        return (string) ($model->member?->user?->name ?? 'Member');
    }
}
