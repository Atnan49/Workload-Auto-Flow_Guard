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

use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\Department;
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
#[Title('Audit Aliran Kerja & Digital Wellbeing — WafGuard')]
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
        $this->requireAuthorizedWorkspace();
    }

    public function inspectLog(int $logId): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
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
        $workspace = $this->resolveActiveWorkspace();
        $logs = $this->buildFilteredQuery($workspace->id)->get();

        return response()->streamDownload(function () use ($logs): void {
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
                    $this->sanitizeCsvCell($log->created_at?->toDateTimeString() ?? '-'),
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

        $allWorkspaceLogs = DecisionLog::where('workspace_id', $workspace->id)->get();
        $members = Member::where('workspace_id', $workspace->id)->orderBy('id')->get();

        $nightPrevented = $allWorkspaceLogs->where('action', DecisionAction::THROTTLE)->count();
        $rerouteCount = $allWorkspaceLogs->where('action', DecisionAction::REROUTE)->count();
        $burnoutTrips = $allWorkspaceLogs->where('action', DecisionAction::TRIP_CIRCUIT)->count();
        $totalLogsCount = max(1, $allWorkspaceLogs->count());
        $overriddenCount = $allWorkspaceLogs->whereNotNull('overridden_at')->count();
        $accuracyPct = number_format((($totalLogsCount - $overriddenCount) / $totalLogsCount) * 100, 1);

        $avgLoad = $members->avg('active_load_pct') ?? 0;
        $wellbeingIndex = (int) max(45, min(99, round(100 - ($avgLoad * 0.35) + ($nightPrevented + $rerouteCount) * 2)));
        $savedHours = max(2, ($nightPrevented + $rerouteCount + $burnoutTrips) * 2);

        $inspectedLog = $this->inspectedLogId
            ? DecisionLog::with(['ticket', 'targetMember', 'protectedMember', 'overriddenBy'])
                ->where('workspace_id', $workspace->id)
                ->find($this->inspectedLogId)
            : null;

        $weeklyBars = [
            ['day' => 'Sen', 'peak' => 64, 'protected' => 42],
            ['day' => 'Sel', 'peak' => 78, 'protected' => 55],
            ['day' => 'Rab', 'peak' => 72, 'protected' => 48],
            ['day' => 'Kam', 'peak' => 84, 'protected' => 62],
            ['day' => 'Jum', 'peak' => 76, 'protected' => 58],
            ['day' => 'Sab', 'peak' => 38, 'protected' => 24],
            ['day' => 'Min', 'peak' => 25, 'protected' => 18],
        ];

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
            'totalLogsCount' => $allWorkspaceLogs->count(),
            'nonOverriddenCount' => $allWorkspaceLogs->count() - $overriddenCount,
            'inspectedLog' => $inspectedLog,
            'weeklyBars' => $weeklyBars,
            'actions' => DecisionAction::cases(),
            'sources' => DecisionSource::cases(),
            'departments' => Department::cases(),
        ]);
    }
}
