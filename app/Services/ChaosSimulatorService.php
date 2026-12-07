<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;

class ChaosSimulatorService
{
    public function __construct(
        private readonly CircuitBreakerEngine $engine,
    ) {}

    /**
     * @return array<int, DecisionLog>
     */
    public function runPreset(Workspace $workspace, string $presetKey): array
    {
        $normalizedKey = $presetKey === 'daytime_deep_focus_bug' ? 'daytime_deep_focus' : $presetKey;

        $presets = [
            'night_storm' => [
                'clock' => '22:30',
                'items' => [
                    [
                        TicketSource::SIMULATOR,
                        TicketType::INCIDENT,
                        'Gateway payment 504 timeout di production',
                        'Pembayaran QRIS dan VA gagal total di jam malam.',
                    ],
                    [
                        TicketSource::SIMULATOR,
                        TicketType::REVISION,
                        'Urgent tolong ganti warna banner promo malam ini',
                        'Revisi visual non-kritis pukul 22:30 WIB.',
                    ],
                ],
            ],
            'daytime_deep_focus' => [
                'clock' => '10:30',
                'items' => [
                    [
                        TicketSource::SIMULATOR,
                        TicketType::BUG,
                        'Bug filter harga di halaman promo web',
                        'Urutan filter diskon tidak konsisten di katalog.',
                    ],
                ],
            ],
            'overloaded_revision' => [
                'clock' => '15:00',
                'items' => [
                    [
                        TicketSource::SIMULATOR,
                        TicketType::REVISION,
                        'Revisi struktur skema laporan keuangan Q4',
                        'Perubahan besar rekonsiliasi kuartal.',
                    ],
                ],
            ],
            'cross_division_vip' => [
                'clock' => '14:00',
                'items' => [
                    [
                        TicketSource::CS_DESK,
                        TicketType::COMPLAINT,
                        'Komplain mitra VIP: selisih rekonsiliasi invoice korporat',
                        'Mitra korporat butuh penyesuaian invoice Finance/Ops segera.',
                    ],
                ],
            ],
        ];

        $config = $presets[$normalizedKey] ?? null;
        if ($config === null) {
            return [];
        }

        $workspace->update(['simulated_clock' => $config['clock']]);

        if ($normalizedKey === 'daytime_deep_focus') {
            Member::where('workspace_id', $workspace->id)
                ->where('department', Department::IT->value)
                ->first()
                ?->update(['deep_focus_until' => now()->addMinutes(45)]);
        } elseif ($normalizedKey === 'overloaded_revision') {
            Member::where('workspace_id', $workspace->id)
                ->orderByDesc('active_load_pct')
                ->first()
                ?->update(['active_load_pct' => 92, 'circuit_state' => CircuitState::OPEN]);
        }

        $logs = [];
        foreach ($config['items'] as [$source, $type, $title, $description]) {
            $ticket = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => $source,
                'ticket_type' => $type,
                'title' => $title,
                'description' => $description,
                'reporter_name' => 'Chaos Simulator',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => 2,
            ]);

            $logs[] = $this->engine->routeTicket($ticket);
        }

        return $logs;
    }
}
