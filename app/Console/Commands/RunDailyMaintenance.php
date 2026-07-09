<?php

namespace App\Console\Commands;

use App\Jobs\PredictOverdueRisk;
use App\Models\Book;
use App\Models\BookStock;
use App\Models\Borrow;
use App\Models\Member;
use App\Models\Reservation;
use App\Notifications\OverdueReminder;
use Illuminate\Console\Command;

class RunDailyMaintenance extends Command
{
    protected $signature = 'library:daily {--no-ai : Skip dispatching AI risk scoring}';

    protected $description = 'Daily maintenance: overdue borrows, fines, overdue stock, expired reservations, reminders.';

    public function handle(): int
    {
        $this->markOverdueBorrows();
        $this->markOverdueStock();
        $this->expireReservations();

        if (! $this->option('no-ai')) {
            $this->refreshRiskScores();
        }

        $this->info('Daily maintenance complete.');

        return self::SUCCESS;
    }

    // AC-45 + recalculate fines (AC-86)
    protected function markOverdueBorrows(): void
    {
        $outstanding = Borrow::whereIn('status', [
                Borrow::STATUS_ACTIVE,
                Borrow::STATUS_OVERDUE,
                Borrow::STATUS_UNRETURNED,
                Borrow::STATUS_LOST,
            ])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->get();

        foreach ($outstanding as $borrow) {
            $daysLate = (int) \Illuminate\Support\Carbon::parse($borrow->due_date)
                ->startOfDay()
                ->diffInDays(now()->startOfDay());
            $fine = Borrow::calculateFine($borrow->due_date, now());
            $hasAppeal = $borrow->appeal()->exists();
            $hasIssueReport = $borrow->issueReport()->exists();
            $newStatus = match (true) {
                $daysLate >= 30 && ! $hasAppeal && ! $hasIssueReport => Borrow::STATUS_LOST,
                $daysLate >= 15 => Borrow::STATUS_UNRETURNED,
                default => Borrow::STATUS_OVERDUE,
            };

            $borrow->update([
                'status' => $newStatus,
                'fine_amount' => $fine,
            ]);
            $borrow->member->recalculateFineTotal();

            // AC-88: overdue reminder (mail + database).
            $borrow->member->user->notify(new OverdueReminder($borrow->load('book')));
        }

        $this->line("Updated {$outstanding->count()} outstanding borrow(s).");
    }

    // AC-31: pending stock past expected_date becomes overdue
    protected function markOverdueStock(): void
    {
        $count = BookStock::where('status', BookStock::STATUS_PENDING)
            ->whereNotNull('expected_date')
            ->whereDate('expected_date', '<', now()->toDateString())
            ->update(['status' => BookStock::STATUS_OVERDUE]);

        // Recompute affected books' stock status.
        Book::all()->each->refreshStockStatus();

        $this->line("Marked {$count} overdue stock entr(ies).");
    }

    // AC-50: reservations expire after 48h
    protected function expireReservations(): void
    {
        $count = Reservation::whereIn('status', [Reservation::STATUS_PENDING, Reservation::STATUS_BORROWED])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => Reservation::STATUS_CANCELLED]);

        $this->line("Expired {$count} reservation(s).");
    }

    // AC-69: refresh AI risk scores (bonus)
    protected function refreshRiskScores(): void
    {
        Member::pluck('id')->each(fn ($id) => PredictOverdueRisk::dispatch($id));
        $this->line('Dispatched AI risk scoring jobs.');
    }
}
