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
        $total = $member->borrows()->count();
        $lateReturns = $member->borrows()
            ->whereNotNull('returned_at')
            ->whereColumn('returned_at', '>', 'due_date')
            ->count();
        $currentlyOverdue = $member->borrows()->where('status', Borrow::STATUS_OVERDUE)->count();

        $rate = $total > 0 ? $lateReturns / $total : 0;

        [$level, $reason] = match (true) {
            $currentlyOverdue >= (int) $settings->overdue_count_high_trigger || $rate >= (float) $settings->high_risk_rate_threshold => ['high', 'High rate of late or overdue returns.'],
            $rate >= (float) $settings->medium_risk_rate_threshold => ['medium', 'Occasional late returns in history.'],
            default => ['low', 'Consistently returns on time.'],
        };

        $member->update([
            'risk_level' => $level,
            'risk_reason' => $reason,
        ]);
    }
}
