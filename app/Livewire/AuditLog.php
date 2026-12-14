<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\AuditLog
 * Route: /audit
 * Sesuai 06 - Audit & Wellbeing (/audit) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\DecisionLog;
use App\Models\Member;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts::app')]
#[Title('Audit Aliran Kerja & Digital Wellbeing - WafGuard')]
class AuditLog extends Component
{
    use ResolvesWorkspace;
    use WithPagination;

    public string $period = '7d';

    public string $filterAction = 'all';

    public string $filterSource = 'all';

    public string $filterDepartment = 'all';

    public string $filterOverridden = 'all';

    public ?int $inspectedLogId = null;

    public function updating(string $property): void
    {
        if (in_array($property, ['period', 'filterAction', 'filterSource', 'filterDepartment', 'filterOverridden'], true)) {
            $this->resetPage();
        }
    }

    public function mount(): void
    {
        $this->requireAuthorizedWorkspace(UserRole::LEAD);
    }

    public function inspectLog(int $logId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $log = DecisionLog::where('workspace_id', $workspace->id)->findOrFail($logId);
        $this->inspectedLogId = $log->id;
    }

    public function closeInspection(): void
    {
        $this->inspectedLogId = null;
    }

    public function exportCsv(): StreamedResponse
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            abort(403, 'Anda tidak memiliki izin untuk mengekspor log audit.');
        }
        $logs = $this->buildFilteredQuery($workspace->id)->get();
        $tz = $workspace->timezone ?: 'Asia/Jakarta';

        return response()->streamDownload(function () use ($logs, $tz): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Waktu',
                'Kode Tiket',
                'Sumber AI',
                'Aksi',
                'Target Anggota',
                'Anggota Dilindungi',
                'Blocker Prob',
                'Recovery Prob',
                'Cognitive Score',
                'Confidence',
                'Overridden',
                'Alasan',
            ]);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($log->created_at?->copy()->setTimezone($tz)->toDateTimeString() ?? '-'),
                    $this->sanitizeCsvCell($log->ticket?->tracking_code ?? '-'),
                    $this->sanitizeCsvCell($log->decision_source?->value ?? '-'),
                    $this->sanitizeCsvCell($log->action?->value ?? '-'),
                    $this->sanitizeCsvCell($log->targetMember?->name ?? '-'),
                    $this->sanitizeCsvCell($log->protectedMember?->name ?? '-'),
                    $log->critical_blocker_prob,
                    $log->recovery_violation_prob,
                    $log->cognitive_impact_score,
                    $log->confidence,
                    $log->overridden_at ? 'Ya' : 'Tidak',
                    $this->sanitizeCsvCell($log->reason_summary ?? '-'),
                ]);
            }

            fclose($handle);
        }, "wafguard-audit-{$workspace->slug}.csv");
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }

    protected function buildFilteredQuery(int $workspaceId)
    {
        $query = DecisionLog::with(['ticket', 'targetMember', 'protectedMember', 'overriddenBy'])
            ->where('workspace_id', $workspaceId)
            ->latest();

        if ($this->period === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($this->period === '7d') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($this->period === '30d') {
            $query->where('created_at', '>=', now()->subDays(30));
        }

        if ($this->filterAction !== 'all') {
            $query->where('action', $this->filterAction);
        }

        if ($this->filterSource !== 'all') {
            $query->where('decision_source', $this->filterSource);
        }

        if ($this->filterOverridden === 'yes') {
            $query->whereNotNull('overridden_at');
        } elseif ($this->filterOverridden === 'no') {
            $query->whereNull('overridden_at');
        }

        if ($this->filterDepartment !== 'all') {
            $dept = $this->filterDepartment;
            $query->where(function ($q) use ($dept): void {
                $q->whereHas('targetMember', fn ($mq) => $mq->where('department', $dept))
                    ->orWhereHas('protectedMember', fn ($mq) => $mq->where('department', $dept));
            });
        }

        return $query;
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();
        $logs = $this->buildFilteredQuery($workspace->id)->paginate(5);

        $periodQuery = DecisionLog::where('workspace_id', $workspace->id);
        if ($this->period === 'today') {
            $periodQuery->whereDate('created_at', today());
        } elseif ($this->period === '7d') {
            $periodQuery->where('created_at', '>=', now()->subDays(7));
        } elseif ($this->period === '30d') {
            $periodQuery->where('created_at', '>=', now()->subDays(30));
        }

        $periodLogs = $periodQuery->get();
        $members = Member::where('workspace_id', $workspace->id)->orderBy('id')->get();

        $nightPrevented = $periodLogs->where('action', DecisionAction::THROTTLE)->count();
        $rerouteCount = $periodLogs->where('action', DecisionAction::REROUTE)->count();
        $burnoutTrips = $periodLogs->where('action', DecisionAction::TRIP_CIRCUIT)->count();

        $aiLogs = $periodLogs->whereNull('overridden_at');
        $overrideLogs = $periodLogs->whereNotNull('overridden_at');
        $overriddenTicketIds = $overrideLogs->pluck('ticket_id')->filter()->unique();
        $aiTotalCount = $aiLogs->count();
        $agreedCount = $aiLogs->reject(fn (DecisionLog $l): bool => $overriddenTicketIds->contains($l->ticket_id))->count();
        $accuracyPct = $aiTotalCount > 0
            ? number_format(($agreedCount / $aiTotalCount) * 100, 1)
            : '0.0';

        $avgLoad = $members->avg('active_load_pct') ?? 0;
        $maxLoad = $members->max('active_load_pct') ?? 0;
        $openCount = $members->where('circuit_state', CircuitState::OPEN)->count();
        $halfOpenCount = $members->where('circuit_state', CircuitState::HALF_OPEN)->count();
        $wellbeingIndex = $members->isEmpty()
            ? 0
            : (int) max(0, min(100, round(
                100 - ($avgLoad * 0.45) - ($maxLoad * 0.25) - ($openCount * 10) - ($halfOpenCount * 4) + min(10, ($nightPrevented + $rerouteCount) * 2)
            )));
        $savedHours = ($nightPrevented + $rerouteCount + $burnoutTrips) * 2;

        $inspectedLog = $this->inspectedLogId
            ? DecisionLog::with(['ticket', 'targetMember', 'protectedMember', 'overriddenBy'])
                ->where('workspace_id', $workspace->id)
                ->find($this->inspectedLogId)
            : null;

        $weeklyStats = $this->buildWeeklyChartStats($workspace->id, $workspace->timezone ?: 'Asia/Jakarta');

        return view('livewire.audit-log', [
            'workspace' => $workspace,
            'logs' => $logs,
            'members' => $members,
            'nightPrevented' => $nightPrevented,
            'rerouteCount' => $rerouteCount,
            'burnoutTrips' => $burnoutTrips,
            'accuracyPct' => $accuracyPct,
            'wellbeingIndex' => $wellbeingIndex,
            'savedHours' => $savedHours,
            'totalLogsCount' => $aiTotalCount,
            'nonOverriddenCount' => $agreedCount,
            'inspectedLog' => $inspectedLog,
            'weeklyBars' => $weeklyStats['bars'],
            'hasWeeklyData' => $weeklyStats['hasData'],
            'weeklyTotalDecisions' => $weeklyStats['totalDecisions'],
            'weeklyProtectedCount' => $weeklyStats['protectedCount'],
            'interruptionReductionPct' => $weeklyStats['interruptionReductionPct'],
            'maxProtectedPeak' => $weeklyStats['maxProtectedPeak'],
            'actions' => DecisionAction::cases(),
            'sources' => DecisionSource::cases(),
            'departments' => $members->pluck('department')->filter()->unique(fn (string $d): string => mb_strtolower($d))->values()->all() ?: Department::presets(),
        ]);
    }

    /**
     * @return array{
     *     bars: list<array{day: string, date: string, peak: int, protected: int, total: int}>,
     *     hasData: bool,
     *     totalDecisions: int,
     *     protectedCount: int,
     *     interruptionReductionPct: int,
     *     maxProtectedPeak: int
     * }
     */
    private function buildWeeklyChartStats(int $workspaceId, string $timezone): array
    {
        $dayLabels = [0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];
        $today = now($timezone)->startOfDay();
        $windowStart = $today->copy()->subDays(6);

        $recentLogs = DecisionLog::where('workspace_id', $workspaceId)
            ->whereNull('overridden_at')
            ->where('created_at', '>=', $windowStart->copy()->utc())
            ->get();

        $logsByDate = $recentLogs->groupBy(
            fn (DecisionLog $log): string => $log->created_at
                ? $log->created_at->copy()->setTimezone($timezone)->toDateString()
                : $today->toDateString()
        );

        $bars = [];
        $totalDecisions = 0;
        $protectedCount = 0;
        $maxProtectedPeak = 0;

        for ($offset = 6; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset);
            $dateKey = $date->toDateString();
            $dayLogs = $logsByDate->get($dateKey, collect());

            $dayPeak = 0;
            $dayProtected = 0;

            foreach ($dayLogs as $log) {
                $totalDecisions++;
                $isProtected = in_array($log->action, [
                    DecisionAction::THROTTLE,
                    DecisionAction::REROUTE,
                    DecisionAction::TRIP_CIRCUIT,
                ], true);

                if ($isProtected) {
                    $protectedCount++;
                }

                $snapshotMembers = is_array($log->state_snapshot) ? ($log->state_snapshot['members'] ?? null) : null;
                $baseMaxLoad = 0;
                if (is_array($snapshotMembers) && $snapshotMembers !== []) {
                    foreach ($snapshotMembers as $memberRow) {
                        $baseMaxLoad = max($baseMaxLoad, (int) ($memberRow['active_load_pct'] ?? 0));
                    }
                }

                $impulse = (int) round(((int) $log->cognitive_impact_score) * 0.6);
                $rawPeak = $baseMaxLoad > 0
                    ? min(100, $baseMaxLoad + $impulse)
                    : min(100, max($impulse, (int) $log->cognitive_impact_score));

                // Protected actions deflect the incoming spike so effective load stays at pre-spike base.
                $afterProtection = $isProtected
                    ? min($rawPeak, max(0, $baseMaxLoad))
                    : $rawPeak;

                $dayPeak = max($dayPeak, $rawPeak);
                $dayProtected = max($dayProtected, $afterProtection);
            }

            $maxProtectedPeak = max($maxProtectedPeak, $dayProtected);

            $bars[] = [
                'day' => $dayLabels[$date->dayOfWeek],
                'date' => $date->format('d M'),
                'peak' => $dayPeak,
                'protected' => $dayProtected,
                'total' => $dayLogs->count(),
            ];
        }

        return [
            'bars' => $bars,
            'hasData' => $totalDecisions > 0,
            'totalDecisions' => $totalDecisions,
            'protectedCount' => $protectedCount,
            'interruptionReductionPct' => $totalDecisions > 0 ? (int) round(($protectedCount / $totalDecisions) * 100) : 0,
            'maxProtectedPeak' => $maxProtectedPeak,
        ];
    }
}
