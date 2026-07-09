<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BookReport;
use App\Models\BookStock;
use App\Models\Borrow;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\FineAdjustment;
use App\Models\FinePayment;
use App\Models\Member;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);

        $visibleLogs = $this->visibleLogsFor($request->user());
        $query = $this->applyFilters((clone $visibleLogs)->with(['actor', 'target']), $filters);

        $logs = $query->latest('created_at')->paginate(30)->withQueryString();
        $logs->getCollection()->loadMorph('target', [
            Borrow::class => ['book', 'member.user'],
            Reservation::class => ['book', 'member.user', 'approver'],
            FineAdjustment::class => ['member.user', 'recordedBy'],
            FinePayment::class => ['member.user', 'recordedBy'],
            Review::class => ['book', 'member.user'],
            BookStock::class => ['book'],
            BookReport::class => ['book'],
            ChatThread::class => ['member.user', 'assignedStaff'],
            ChatMessage::class => ['thread.member.user', 'sender'],
        ]);

        $groupedLogs = $filters['group_by'] === 'actor'
            ? $logs->getCollection()->groupBy(fn (AuditLog $log) => ($log->actor_name_snapshot ?? 'System') . '|' . ($log->actor_role_snapshot ?? 'system'))
            : collect();

        $base = clone $visibleLogs;
        $stats = [
            'total' => (clone $base)->count(),
            'borrowing' => (clone $base)->whereIn('module', ['Borrowing', 'Reservations'])->count(),
            'returns' => (clone $base)->whereIn('event_type', ['returned', 'marked_overdue'])->count(),
            'cancellations' => (clone $base)->where('event_type', 'cancelled')->count(),
        ];

        $modules = (clone $visibleLogs)->select('module')->distinct()->orderBy('module')->pluck('module')->filter()->values();
        $eventTypes = (clone $visibleLogs)->select('event_type')->distinct()->orderBy('event_type')->pluck('event_type')->filter()->values();
        $actorRoles = (clone $visibleLogs)
            ->select('actor_role_snapshot')
            ->distinct()
            ->orderBy('actor_role_snapshot')
            ->pluck('actor_role_snapshot')
            ->filter()
            ->unique()
            ->values();
        $actors = (clone $visibleLogs)
            ->select('actor_id', 'actor_name_snapshot', 'actor_role_snapshot')
            ->whereNotNull('actor_name_snapshot')
            ->distinct()
            ->orderBy('actor_name_snapshot')
            ->get();
        $members = Member::query()
            ->with('user')
            ->whereHas('user', fn ($query) => $query->where('role', User::ROLE_MEMBER))
            ->orderBy('member_code')
            ->get();
        $actorRoleCounts = (clone $visibleLogs)
            ->selectRaw("COALESCE(actor_role_snapshot, 'system') as role, COUNT(*) as total")
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('dashboards.activity', compact(
            'logs',
            'groupedLogs',
            'filters',
            'stats',
            'modules',
            'eventTypes',
            'actorRoles',
            'actors',
            'members',
            'actorRoleCounts'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFrom($request);
        $query = $this->applyFilters($this->visibleLogsFor($request->user()), $filters)
            ->latest('created_at');
        $fileName = 'audit-logs-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Date Time',
                'Actor',
                'Actor Role',
                'Module',
                'Action',
                'Target',
                'Details',
                'Status',
                'IP Address',
            ]);

            $query->chunk(500, function ($logs) use ($handle): void {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        optional($log->created_at)->format('Y-m-d H:i:s'),
                        $log->actor_name_snapshot ?? 'System',
                        $log->actor_role_snapshot ?? 'system',
                        $log->module,
                        $log->event_type,
                        $log->target_label,
                        $log->description,
                        $log->status,
                        $log->ip_address,
                    ]);
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtersFrom(Request $request): array
    {
        return [
            'search' => (string) $request->query('search', ''),
            'module' => (string) $request->query('module', 'all'),
            'event_type' => (string) $request->query('event_type', 'all'),
            'actor_role' => (string) $request->query('actor_role', 'all'),
            'actor_id' => (string) $request->query('actor_id', 'all'),
            'member_id' => (string) $request->query('member_id', 'all'),
            'start_date' => (string) $request->query('start_date', ''),
            'end_date' => (string) $request->query('end_date', ''),
            'group_by' => (string) $request->query('group_by', 'timeline'),
        ];
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        $query->search($filters['search']);

        if ($filters['module'] !== 'all') {
            $query->where('module', $filters['module']);
        }

        if ($filters['event_type'] !== 'all') {
            $query->where('event_type', $filters['event_type']);
        }

        if ($filters['actor_role'] !== 'all') {
            $query->where('actor_role_snapshot', $filters['actor_role']);
        }

        if ($filters['actor_id'] === 'system') {
            $query->whereNull('actor_id');
        } elseif ($filters['actor_id'] !== 'all') {
            $query->where('actor_id', (int) $filters['actor_id']);
        }

        if ($filters['member_id'] !== 'all') {
            $this->filterByMember($query, (int) $filters['member_id']);
        }

        if ($filters['start_date'] !== '') {
            $query->where('created_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }

        if ($filters['end_date'] !== '') {
            $query->where('created_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query;
    }

    private function visibleLogsFor(User $user): Builder
    {
        $query = AuditLog::query();

        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isLibrarian()) {
            $memberHistoryTargets = [
                Member::class,
                Borrow::class,
                Reservation::class,
                FinePayment::class,
                FineAdjustment::class,
                Review::class,
                BookReport::class,
                ChatThread::class,
                ChatMessage::class,
            ];

            return $query->where(function (Builder $query) use ($memberHistoryTargets): void {
                $query->where('actor_role_snapshot', User::ROLE_MEMBER)
                    ->orWhereIn('target_type', $memberHistoryTargets)
                    ->orWhereIn('module', [
                        'Members',
                        'Borrowing',
                        'Reservations',
                        'Payments',
                        'Reviews',
                        'Reports',
                        'Chat',
                    ]);
            });
        }

        return $query->whereRaw('1 = 0');
    }

    private function filterByMember($query, int $memberId): void
    {
        $member = Member::with('user')->find($memberId);

        if (! $member) {
            $query->whereRaw('1 = 0');

            return;
        }

        $borrowIds = Borrow::where('member_id', $memberId)->pluck('id');
        $reservationIds = Reservation::where('member_id', $memberId)->pluck('id');
        $finePaymentIds = FinePayment::where('member_id', $memberId)->pluck('id');
        $fineAdjustmentIds = FineAdjustment::where('member_id', $memberId)->pluck('id');
        $reviewIds = Review::where('member_id', $memberId)->pluck('id');
        $chatThreadIds = ChatThread::where('member_id', $memberId)->pluck('id');
        $chatMessageIds = ChatMessage::whereIn('chat_thread_id', $chatThreadIds)->pluck('id');

        $query->where(function ($query) use ($member, $borrowIds, $reservationIds, $finePaymentIds, $fineAdjustmentIds, $reviewIds, $chatThreadIds, $chatMessageIds): void {
            $query->where('actor_id', $member->user_id)
                ->orWhere(fn ($query) => $query->where('target_type', Borrow::class)->whereIn('target_id', $borrowIds))
                ->orWhere(fn ($query) => $query->where('target_type', Reservation::class)->whereIn('target_id', $reservationIds))
                ->orWhere(fn ($query) => $query->where('target_type', FinePayment::class)->whereIn('target_id', $finePaymentIds))
                ->orWhere(fn ($query) => $query->where('target_type', FineAdjustment::class)->whereIn('target_id', $fineAdjustmentIds))
                ->orWhere(fn ($query) => $query->where('target_type', Review::class)->whereIn('target_id', $reviewIds))
                ->orWhere(fn ($query) => $query->where('target_type', ChatThread::class)->whereIn('target_id', $chatThreadIds))
                ->orWhere(fn ($query) => $query->where('target_type', ChatMessage::class)->whereIn('target_id', $chatMessageIds));
        });
    }
}
