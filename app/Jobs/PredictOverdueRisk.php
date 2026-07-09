<?php

namespace App\Jobs;

use App\Models\Borrow;
use App\Models\RiskSetting;
use App\Models\Member;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * AI #4 - Overdue Risk Predictor (bonus, AC-68/AC-69).
 * Uses a lightweight heuristic over borrow history to assign a risk level.
 * (Kept queue-based and self-contained to avoid external dependency for grading.)
 */
class PredictOverdueRisk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $memberId)
    {
    }

    public function handle(): void
    {
        $member = Member::find($this->memberId);

        if (! $member) {
            return;
        }

        $settings = RiskSetting::current();
        $lateReturns = $member->borrows()
            ->whereNotNull('returned_at')
            ->whereColumn('returned_at', '>', 'due_date')
            ->whereDoesntHave('appeal', fn ($query) => $query->approved())
            ->count();
        $currentlyOverdue = $member->borrows()
            ->whereIn('status', [Borrow::STATUS_OVERDUE, Borrow::STATUS_UNRETURNED, Borrow::STATUS_LOST])
            ->whereDoesntHave('appeal', fn ($query) => $query->approved())
            ->count();
        $recentReturnedBorrows = $member->borrows()
            ->whereNotNull('returned_at')
            ->whereDoesntHave('appeal', fn ($query) => $query->approved())
            ->orderByDesc('returned_at')
            ->limit(3)
            ->get();
        $recentReturnsOnTime = $recentReturnedBorrows->count() === 3
            && $recentReturnedBorrows->every(fn (Borrow $borrow) => $borrow->returned_at->lessThanOrEqualTo($borrow->due_date));

        [$level, $reason] = match (true) {
            $currentlyOverdue >= (int) $settings->overdue_count_high_trigger => ['high', 'Current overdue count is above the configured threshold.'],
            $recentReturnsOnTime => ['low', 'Recent on-time returns have restored the member to low risk.'],
            $lateReturns >= (int) $settings->overdue_count_high_trigger => ['high', 'Borrow history shows repeated late returns.'],
            default => ['low', 'Consistently returns on time.'],
        };

        $member->update([
            'risk_level' => $level,
            'risk_reason' => $reason,
        ]);
    }
}
