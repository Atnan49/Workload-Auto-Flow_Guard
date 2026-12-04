<?php

namespace Database\Seeders;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Enums\UserRole;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WafGuardDemoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat akun login NusaShop
        $lead = User::firstOrCreate(
            ['email' => 'lead@nusashop.test'],
            [
                'name' => 'Dina',
                'password' => Hash::make('password'),
                'role' => UserRole::LEAD,
            ]
        );

        $cs = User::firstOrCreate(
            ['email' => 'cs@nusashop.test'],
            [
                'name' => 'CS Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::CS,
            ]
        );

        $budiUser = User::firstOrCreate(
            ['email' => 'budi@nusashop.test'],
            [
                'name' => 'Budi',
                'password' => Hash::make('password'),
                'role' => UserRole::MEMBER,
            ]
        );

        // 2. Buat workspace
        $demo = Workspace::firstOrCreate(
            ['slug' => 'demo-template'],
            [
                'name' => 'Demo Template',
                'is_demo' => true,
                'demo_template' => true,
                'webhook_secret' => Str::random(64),
            ]
        );

        $company = Workspace::firstOrCreate(
            ['slug' => 'nusashop'],
            [
                'owner_user_id' => $lead->id,
                'name' => 'NusaShop',
                'is_demo' => false,
                'demo_template' => false,
                'webhook_secret' => Str::random(64),
            ]
        );

        // 3. Buat member di kedua workspace
        $demoMembers = $this->createMembers($demo);
        $companyMembers = $this->createMembers($company, [
            'Dina' => $lead->id,
            'Sari' => $cs->id,
            'Budi' => $budiUser->id,
        ]);

        // 4. Buat tiket dan decision logs
        $this->createTickets($demo, $demoMembers, 'D');
        $this->createTickets($company, $companyMembers, 'N');
    }

    /**
     * @param  array<string, int>  $userMap
     * @return array<string, Member>
     */
    private function createMembers(
        Workspace $workspace,
        array $userMap = []
    ): array {
        $definitions = [
            [
                'name' => 'Andi',
                'role_title' => 'Backend Developer',
                'department' => Department::IT,
                'skills' => ['backend', 'database', 'api'],
                'active_load_pct' => 39,
            ],
            [
                'name' => 'Budi',
                'role_title' => 'Support IT',
                'department' => Department::IT,
                'skills' => ['support', 'troubleshooting', 'networking'],
                'is_standby' => true,
            ],
            [
                'name' => 'Citra',
                'role_title' => 'Frontend Developer',
                'department' => Department::CREATIVE,
                'skills' => ['frontend', 'ui', 'javascript'],
                'active_load_pct' => 24,
            ],
            [
                'name' => 'Dina',
                'role_title' => 'Operations Lead',
                'department' => Department::OPERATIONS,
                'skills' => ['operations', 'management', 'coordination'],
            ],
            [
                'name' => 'Sari',
                'role_title' => 'Customer Support',
                'department' => Department::CS,
                'skills' => ['customer_service', 'triage', 'refund'],
                'protected_count' => 1,
            ],
            [
                'name' => 'Eko',
                'role_title' => 'Finance Ops',
                'department' => Department::FINANCE,
                'skills' => ['finance', 'reporting', 'reconciliation'],
                'protected_count' => 1,
            ],
        ];

        $members = [];

        foreach ($definitions as $definition) {
            $name = $definition['name'];

            $members[$name] = Member::firstOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'name' => $name,
                ],
                [
                    'user_id' => $userMap[$name] ?? null,
                    'role_title' => $definition['role_title'],
                    'department' => $definition['department'],
                    'skills' => $definition['skills'],
                    'is_standby' => $definition['is_standby'] ?? false,
                    'active_load_pct' => $definition['active_load_pct'] ?? 0,
                    'circuit_state' => CircuitState::CLOSED,
                    'late_night_count_48h' => 0,
                    'protected_count' => $definition['protected_count'] ?? 0,
                ]
            );
        }

        return $members;
    }

    private function createTickets(
        Workspace $workspace,
        array $members,
        string $prefix
    ): void {
        $definitions = [
            [
                'code' => "WAF-{$prefix}001",
                'title' => 'Checkout gagal memproses pembayaran',
                'description' => 'Pelanggan mengalami kegagalan saat melakukan pembayaran.',
                'type' => TicketType::INCIDENT,
                'status' => TicketStatus::IN_PROGRESS,
                'member' => 'Andi',
                'protected' => null,
                'action' => DecisionAction::ALLOW,
                'started_at' => now()->subMinutes(15),
            ],
            [
                'code' => "WAF-{$prefix}002",
                'title' => 'Tampilan katalog tidak responsif',
                'description' => 'Tampilan katalog bermasalah pada perangkat mobile.',
                'type' => TicketType::BUG,
                'status' => TicketStatus::ASSIGNED,
                'member' => 'Citra',
                'protected' => null,
                'action' => DecisionAction::ALLOW,
                'started_at' => null,
            ],
            [
                'code' => "WAF-{$prefix}003",
                'title' => 'Permintaan pengecekan status pesanan',
                'description' => 'Pelanggan membutuhkan informasi status pesanan.',
                'type' => TicketType::COMPLAINT,
                'status' => TicketStatus::CS_TRIAGE,
                'member' => 'Budi',
                'protected' => 'Sari',
                'action' => DecisionAction::THROTTLE,
                'started_at' => null,
            ],
            [
                'code' => "WAF-{$prefix}004",
                'title' => 'Revisi laporan transaksi bulanan',
                'description' => 'Diperlukan penyesuaian laporan transaksi bulanan.',
                'type' => TicketType::REVISION,
                'status' => TicketStatus::QUEUED_DIGEST,
                'member' => 'Eko',
                'protected' => 'Eko',
                'action' => DecisionAction::REROUTE,
                'started_at' => null,
            ],
        ];

        foreach ($definitions as $index => $definition) {
            $member = $members[$definition['member']];
            $protectedMember = $definition['protected'] !== null
                ? $members[$definition['protected']]
                : null;

            $ticket = Ticket::firstOrCreate(
                ['tracking_code' => $definition['code']],
                [
                    'workspace_id' => $workspace->id,
                    'source' => TicketSource::CUSTOMER_PORTAL,
                    'ticket_type' => $definition['type'],
                    'title' => $definition['title'],
                    'description' => $definition['description'],
                    'reporter_name' => 'Pelanggan NusaShop',
                    'reporter_contact' => 'customer@example.test',
                    'status' => $definition['status'],
                    'assigned_member_id' => $member->id,
                    'cognitive_weight' => 2,
                    'started_at' => $definition['started_at'],
                ]
            );

            DecisionLog::firstOrCreate(
                ['ticket_id' => $ticket->id],
                [
                    'workspace_id' => $workspace->id,
                    'decision_source' => DecisionSource::JEV,
                    'action' => $definition['action'],
                    'target_member_id' => $member->id,
                    'protected_member_id' => $protectedMember?->id,
                    'critical_blocker_prob' => 0.150 + ($index * 0.050),
                    'recovery_violation_prob' => 0.100 + ($index * 0.050),
                    'cognitive_impact_score' => 20 + ($index * 10),
                    'sticky_revision_prob' => 0.100 + ($index * 0.050),
                    'confidence' => 0.950,
                    'raw_response' => [
                        'action' => $definition['action']->value,
                        'source' => 'demo_seed',
                    ],
                    'state_snapshot' => [
                        'member' => $member->name,
                        'department' => $member->department->value,
                        'circuit_state' => $member->circuit_state->value,
                    ],
                    'reason_summary' => 'Keputusan awal dari data simulasi WafGuard.',
                ]
            );
        }
    }
}
