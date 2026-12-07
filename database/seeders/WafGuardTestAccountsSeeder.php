<?php

namespace Database\Seeders;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class WafGuardTestAccountsSeeder extends Seeder
{
    public function run(): void
    {
        // Seeder akun testing tidak dijalankan di production.
        if (app()->environment('production')) {
            return;
        }

        // 1. Buat empat akun testing
        $accounts = [
            [
                'name' => 'Team Lead',
                'email' => 'lead@wafguard.my.id',
                'role' => UserRole::LEAD,
                'role_title' => 'Team Lead',
                'department' => Department::OPERATIONS,
                'skills' => ['management', 'operations'],
                'is_standby' => false,
            ],
            [
                'name' => 'Customer Support',
                'email' => 'cs@wafguard.my.id',
                'role' => UserRole::CS,
                'role_title' => 'Customer Support',
                'department' => Department::CS,
                'skills' => ['customer_service', 'communication'],
                'is_standby' => false,
            ],
            [
                'name' => 'Backend Engineer',
                'email' => 'backend@wafguard.my.id',
                'role' => UserRole::MEMBER,
                'role_title' => 'Backend Engineer',
                'department' => Department::IT,
                'skills' => ['backend', 'api', 'database'],
                'is_standby' => false,
            ],
            [
                'name' => 'Standby',
                'email' => 'standby@wafguard.my.id',
                'role' => UserRole::MEMBER,
                'role_title' => 'Standby',
                'department' => Department::IT,
                'skills' => ['troubleshooting', 'support'],
                'is_standby' => true,
            ],
        ];

        $users = [];

        foreach ($accounts as $account) {
            $users[$account['email']] = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('WafGuard#2026'),
                    'role' => $account['role'],
                ]
            );
        }

        // 2. Buat satu workspace
        $workspace = Workspace::firstOrCreate(
            ['slug' => 'wafguard-ops'],
            [
                'owner_user_id' => $users['lead@wafguard.my.id']->id,
                'name' => 'WafGuard Ops',
                'is_demo' => false,
                'demo_template' => false,
                'work_start' => '09:00',
                'work_end' => '18:00',
                'timezone' => 'Asia/Jakarta',
                'amber_threshold' => 65,
                'red_threshold' => 85,
                'cooldown_minutes' => 30,
                'webhook_secret' => Str::random(64),
            ]
        );

        // 3. Buat member untuk setiap akun
        foreach ($accounts as $account) {
            $user = $users[$account['email']];

            Member::firstOrCreate(
                [
                    'workspace_id' => $workspace->id,
                    'user_id' => $user->id,
                ],
                [
                    'name' => $account['name'],
                    'role_title' => $account['role_title'],
                    'department' => $account['department'],
                    'skills' => $account['skills'],
                    'is_standby' => $account['is_standby'],
                    'active_load_pct' => 0,
                    'circuit_state' => CircuitState::CLOSED,
                    'late_night_count_48h' => 0,
                    'protected_count' => 0,
                ]
            );
        }
    }
}
