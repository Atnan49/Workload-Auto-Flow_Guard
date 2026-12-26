<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\Department;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use App\Services\CircuitBreakerEngine;
use App\Services\DigestReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircuitBreakerEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_after_hours_pseudo_urgent_is_throttled_to_morning_digest_and_released_in_daytime(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'simulated_clock' => '22:30',
        ]);
        $creative = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::CREATIVE,
            'skills' => ['ui', 'banner'],
        ]);
        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Urgent banget ganti warna banner malam ini',
            'description' => 'Tolong ubah warna banner promo sebelum besok.',
        ]);

        $engine = app(CircuitBreakerEngine::class);
        $log = $engine->routeTicket($ticket);

        $this->assertSame(DecisionAction::THROTTLE, $log->action);
        $this->assertSame(TicketStatus::QUEUED_DIGEST, $ticket->fresh()->status);
        $this->assertSame(1, $creative->fresh()->protected_count);

        // Move clock to 10:30 daytime and release digest
        $workspace->update(['simulated_clock' => '10:30']);
        $ticket->update(['scheduled_release_at' => now()->subMinute()]);

        $released = app(DigestReleaseService::class)->releaseDueIfWorkHours($workspace->fresh());
        $this->assertSame(1, $released);
        $this->assertSame(TicketStatus::ASSIGNED, $ticket->fresh()->status);
        $this->assertSame($creative->id, $ticket->fresh()->assigned_member_id);
    }

    public function test_after_hours_critical_blocker_routes_to_standby_or_escalates_to_lead(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create(['simulated_clock' => '22:30']);
        $primary = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'is_standby' => false,
        ]);
        $standby = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'is_standby' => true,
            'circuit_state' => CircuitState::CLOSED,
        ]);

        $critical = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Payment checkout error 500 production down',
        ]);

        $engine = app(CircuitBreakerEngine::class);
        $log = $engine->routeTicket($critical);

        $this->assertSame($standby->id, $critical->fresh()->assigned_member_id);
        $this->assertSame(TicketStatus::ASSIGNED, $critical->fresh()->status);
        $this->assertContains($log->action, [DecisionAction::ALLOW, DecisionAction::REROUTE]);

        // If no healthy standby exists, escalate to lead
        $standby->update(['circuit_state' => CircuitState::OPEN]);
        $secondCritical = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Checkout gateway timeout down total',
        ]);

        $escalatedLog = $engine->routeTicket($secondCritical);
        $this->assertSame(DecisionAction::ESCALATE_LEAD, $escalatedLog->action);
        $this->assertSame(TicketStatus::ESCALATED_LEAD, $secondCritical->fresh()->status);
    }

    public function test_daytime_sticky_revision_queues_for_break_during_deep_focus_and_trips_circuit_when_overloaded(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'simulated_clock' => '10:30',
            'amber_threshold' => 65,
            'red_threshold' => 85,
            'cooldown_minutes' => 30,
        ]);
        $senior = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'skills' => ['database', 'checkout'],
            'deep_focus_until' => now()->addMinutes(40),
            'active_load_pct' => 70,
            'circuit_state' => CircuitState::HALF_OPEN,
        ]);
        $parent = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $senior->id,
            'status' => TicketStatus::IN_PROGRESS,
            'cognitive_weight' => 4,
        ]);

        // Sticky revision during Deep Focus goes to queued_break
        $revision = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'parent_ticket_id' => $parent->id,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Ganti teks label tombol checkout',
        ]);

        $engine = app(CircuitBreakerEngine::class);
        $revLog = $engine->routeTicket($revision);

        $this->assertSame(DecisionAction::ALLOW, $revLog->action);
        $this->assertSame(TicketStatus::QUEUED_BREAK, $revision->fresh()->status);
        $this->assertSame($senior->id, $revision->fresh()->assigned_member_id);

        // Heavy daytime bug reroutes to healthy peer when available
        $peer = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'skills' => ['frontend', 'api'],
            'active_load_pct' => 15,
            'circuit_state' => CircuitState::CLOSED,
        ]);
        $bug = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Bug query database halaman checkout',
        ]);

        $bugLog = $engine->routeTicket($bug);
        $this->assertSame(DecisionAction::REROUTE, $bugLog->action);
        $this->assertSame($peer->id, $bug->fresh()->assigned_member_id);

        // If no CLOSED peer exists and load crosses red_threshold, trip circuit and park non-critical ticket
        $peer->update(['circuit_state' => CircuitState::OPEN, 'active_load_pct' => 90]);
        $senior->update(['active_load_pct' => 80, 'circuit_state' => CircuitState::HALF_OPEN]);

        $parkedTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Bug kecil tampilan tabel laporan',
        ]);
        $tripLog = $engine->routeTicket($parkedTicket);

        $this->assertSame(DecisionAction::TRIP_CIRCUIT, $tripLog->action);
        $this->assertSame(TicketStatus::PARKED_CIRCUIT, $parkedTicket->fresh()->status);
        $this->assertSame(CircuitState::OPEN, $senior->fresh()->circuit_state);
        $this->assertNotNull($senior->fresh()->circuit_tripped_until);

        // Manual Override assigns directly and logs lead reason
        $lead = User::factory()->create();
        $overrideLog = $engine->applyManualOverride($parkedTicket->fresh(), $peer, $lead, 'Urgent review oleh Lead.');
        $this->assertSame(TicketStatus::ASSIGNED, $parkedTicket->fresh()->status);
        $this->assertSame($peer->id, $parkedTicket->fresh()->assigned_member_id);
        $this->assertSame($lead->id, $overrideLog->overridden_by_user_id);
    }

    public function test_prevents_cross_department_dumping_protects_standby_load_cap_and_heals_expired_circuit(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'red_threshold' => 85,
            'simulated_clock' => '10:30',
        ]);

        $cs = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::CS,
            'skills' => ['customer_service'],
            'active_load_pct' => 0,
            'circuit_state' => CircuitState::CLOSED,
        ]);
        $devA = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'skills' => ['backend', 'api'],
            'active_load_pct' => 48,
            'circuit_state' => CircuitState::CLOSED,
        ]);
        $devB = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'skills' => ['backend', 'api'],
            'active_load_pct' => 0,
            'circuit_state' => CircuitState::CLOSED,
        ]);

        $engine = app(CircuitBreakerEngine::class);

        // Equal skills among CLOSED IT peers -> load balances to devB (0%), not devA (48%), and tech finance-report bug infers IT
        $bug = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Bug query database laporan keuangan lambat',
            'description' => 'Query database timeout saat buka laporan.',
        ]);
        $log = $engine->routeTicket($bug);
        $this->assertSame(DecisionAction::ALLOW, $log->action);
        $this->assertSame($devB->id, $bug->fresh()->assigned_member_id);

        // When all IT members are tripped/overloaded, non-critical IT bug must NOT dump onto CS
        $devA->update(['active_load_pct' => 80, 'circuit_state' => CircuitState::HALF_OPEN]);
        $devB->update(['active_load_pct' => 80, 'circuit_state' => CircuitState::HALF_OPEN]);
        $overflowBug = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Bug filter API katalog produk',
            'description' => 'Filter kategori belum terurut rapi.',
        ]);
        $overflowLog = $engine->routeTicket($overflowBug);
        $this->assertSame(DecisionAction::TRIP_CIRCUIT, $overflowLog->action);
        $this->assertNotSame($cs->id, $overflowBug->fresh()->assigned_member_id);

        // Expired circuit_tripped_until heals automatically on next routeTicket
        $bug->update(['status' => TicketStatus::RESOLVED]);
        $devB->update([
            'active_load_pct' => 0,
            'circuit_state' => CircuitState::OPEN,
            'circuit_tripped_until' => now()->subMinutes(5),
            'cooldown_until' => now()->subMinutes(5),
        ]);
        $healedBug = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Bug API katalog lambat',
            'description' => 'Response endpoint katalog lambat.',
        ]);
        $engine->routeTicket($healedBug);
        $this->assertSame($devB->id, $healedBug->fresh()->assigned_member_id);
        $this->assertSame(CircuitState::CLOSED, $devB->fresh()->circuit_state);

        // After-hours critical incident stops piling onto Standby if it would exceed red_threshold, and manual digest release keeps simulated_clock intact
        $workspace->update(['simulated_clock' => '22:30']);
        $standby = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'is_standby' => true,
            'active_load_pct' => 48,
            'circuit_state' => CircuitState::CLOSED,
        ]);
        $secondCritical = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Database timeout error 504 production down',
        ]);
        $escLog = $engine->routeTicket($secondCritical);
        $this->assertSame(DecisionAction::ESCALATE_LEAD, $escLog->action);
        $this->assertSame(48, $standby->fresh()->active_load_pct);

        $queued = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Ganti warna banner promo',
            'status' => TicketStatus::QUEUED_DIGEST,
        ]);
        app(DigestReleaseService::class)->releaseAllNow($workspace->fresh());
        $this->assertSame('22:30', $workspace->fresh()->simulated_clock);
        $this->assertSame(TicketStatus::ASSIGNED, $queued->fresh()->status);
    }

    public function test_routes_and_isolates_custom_non_it_categories_in_fallback_mode(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'red_threshold' => 85,
            'simulated_clock' => '10:30',
        ]);

        $apoteker = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => 'Farmasi',
            'role_title' => 'Apoteker Senior',
            'skills' => ['obat', 'resep', 'racik'],
            'active_load_pct' => 0,
            'circuit_state' => CircuitState::CLOSED,
        ]);
        $kurir = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => 'Gudang',
            'role_title' => 'Koordinator Pengiriman',
            'skills' => ['packing', 'kurir', 'armada'],
            'active_load_pct' => 0,
            'circuit_state' => CircuitState::CLOSED,
        ]);

        $engine = app(CircuitBreakerEngine::class);

        $rxTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REQUEST,
            'title' => 'Verifikasi resep obat pasien rawat jalan',
            'description' => 'Mohon cek ketersediaan racik obat di unit Farmasi.',
        ]);
        $rxLog = $engine->routeTicket($rxTicket);
        $this->assertSame(DecisionAction::ALLOW, $rxLog->action);
        $this->assertSame($apoteker->id, $rxTicket->fresh()->assigned_member_id);

        $shipTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Armada kurir pengiriman terhenti darurat',
            'description' => 'Packing barang di Gudang belum terangkut.',
        ]);
        $shipLog = $engine->routeTicket($shipTicket);
        $this->assertSame(DecisionAction::ALLOW, $shipLog->action);
        $this->assertSame($kurir->id, $shipTicket->fresh()->assigned_member_id);

        // When Farmasi is overloaded, another non-critical Farmasi request must NOT dump onto Gudang
        $apoteker->update(['active_load_pct' => 80, 'circuit_state' => CircuitState::HALF_OPEN]);
        $overflowRx = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REQUEST,
            'title' => 'Permintaan stok obat racik rutin',
            'description' => 'Cek daftar resep di Farmasi.',
        ]);
        $overflowLog = $engine->routeTicket($overflowRx);
        $this->assertSame(DecisionAction::TRIP_CIRCUIT, $overflowLog->action);
        $this->assertNotSame($kurir->id, $overflowRx->fresh()->assigned_member_id);
    }

    public function test_routes_by_real_skill_and_role_without_operations_bias_or_daytime_standby_hijack(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'simulated_clock' => '10:30',
        ]);

        $lead = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Team Lead',
            'department' => 'Operations',
            'role_title' => 'Team Lead',
            'skills' => ['management', 'operations'],
            'is_standby' => false,
            'active_load_pct' => 0,
        ]);
        $cs = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Customer Support',
            'department' => 'CS',
            'role_title' => 'Customer Support',
            'skills' => ['customer_service', 'communication'],
            'is_standby' => false,
            'active_load_pct' => 0,
        ]);
        $frontend = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Frontend Dev',
            'department' => 'IT',
            'role_title' => 'Frontend Developer',
            'skills' => ['react', 'tailwind', 'komponen'],
            'is_standby' => false,
            'active_load_pct' => 0,
        ]);
        $backend = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Backend Dev',
            'department' => 'IT',
            'role_title' => 'Backend Developer',
            'skills' => ['laravel', 'webhook', 'mysql'],
            'is_standby' => false,
            'active_load_pct' => 0,
        ]);
        $standby = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Standby IT',
            'department' => 'IT',
            'role_title' => 'Standby Engineer',
            'skills' => ['troubleshooting', 'support'],
            'is_standby' => true,
            'active_load_pct' => 0,
        ]);

        $engine = app(CircuitBreakerEngine::class);

        // Single skill match ("react") must beat Operations default fallback (no +4 Operations bias)
        $feTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REQUEST,
            'title' => 'Buat halaman profil React baru',
            'description' => 'Susun ulang layout memakai Tailwind.',
        ]);
        $engine->routeTicket($feTicket);
        $this->assertSame($frontend->id, $feTicket->fresh()->assigned_member_id);

        // Single skill match ("webhook") must route to Backend Dev (not Operations, not Standby)
        $beTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REQUEST,
            'title' => 'Pasang integrasi webhook baru',
            'description' => 'Tambahkan listener Laravel.',
        ]);
        $engine->routeTicket($beTicket);
        $this->assertSame($backend->id, $beTicket->fresh()->assigned_member_id);

        // Underscore skill ("customer_service") must match spaced text ("customer service")
        $csTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REQUEST,
            'title' => 'Bantuan customer service untuk aktivasi akun',
            'description' => 'Butuh panduan komunikasi ke pengguna baru.',
        ]);
        $engine->routeTicket($csTicket);
        $this->assertSame($cs->id, $csTicket->fresh()->assigned_member_id);
    }

    public function test_distinguishes_frontend_backend_design_in_natural_indonesian_and_defers_non_urgent_to_tomorrow(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'simulated_clock' => '10:30',
        ]);

        $lead = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Team Lead',
            'department' => 'Operations',
            'role_title' => 'Team Lead',
            'skills' => ['management', 'operations'],
            'active_load_pct' => 0,
        ]);
        $backend = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Raka Backend',
            'department' => 'IT',
            'role_title' => 'Backend Engineer',
            'skills' => ['backend', 'laravel', 'database'],
            'active_load_pct' => 0,
        ]);
        $frontend = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nadia Frontend',
            'department' => 'IT',
            'role_title' => 'Frontend Developer',
            'skills' => ['frontend', 'react', 'css'],
            'active_load_pct' => 0,
        ]);
        $designer = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Dina Designer',
            'department' => 'Creative',
            'role_title' => 'Graphic Designer',
            'skills' => ['figma', 'banner'],
            'active_load_pct' => 0,
        ]);

        $engine = app(CircuitBreakerEngine::class);

        // 1. Natural Indonesian UI bug (no literal word "frontend"/"react"/"css") -> must go to Frontend, NOT Backend (lower ID)
        $uiBug = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Tombol daftar di tampilan HP kepotong dan berantakan',
            'description' => 'Layout halaman utama geser ke samping di layar ponsel.',
        ]);
        $uiLog = $engine->routeTicket($uiBug);
        $this->assertSame(DecisionAction::ALLOW, $uiLog->action);
        $this->assertSame($frontend->id, $uiBug->fresh()->assigned_member_id);
        $this->assertStringContainsString('Frontend Developer', $uiLog->reason_summary);

        // 2. Natural Indonesian server/data incident -> must go to Backend immediately
        $beIncident = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Data transaksi tidak tersimpan dan server gagal merespons sekarang',
            'description' => 'Pelanggan gagal bayar saat submit form checkout.',
        ]);
        $beLog = $engine->routeTicket($beIncident);
        $this->assertSame(DecisionAction::ALLOW, $beLog->action);
        $this->assertSame($backend->id, $beIncident->fresh()->assigned_member_id);

        // 3. Natural Indonesian visual request -> must go to Designer
        $designReq = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REQUEST,
            'title' => 'Buatkan poster promosi diskon akhir bulan',
            'description' => 'Butuh ilustrasi dan aset visual untuk Instagram.',
        ]);
        $designLog = $engine->routeTicket($designReq);
        $this->assertSame(DecisionAction::ALLOW, $designLog->action);
        $this->assertSame($designer->id, $designReq->fresh()->assigned_member_id);

        // 4. Non-urgent daytime request marked "bisa besok" / "tidak mendesak" -> must defer to tomorrow's Morning Digest
        $tomorrowReq = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Ganti teks footer tentang kami, tidak mendesak bisa besok saja',
            'description' => 'Revisi ringan tulisan halaman profil, tidak buru-buru.',
        ]);
        $tomorrowLog = $engine->routeTicket($tomorrowReq);
        $this->assertSame(DecisionAction::THROTTLE, $tomorrowLog->action);
        $this->assertSame(TicketStatus::QUEUED_DIGEST, $tomorrowReq->fresh()->status);
        $this->assertNull($tomorrowReq->fresh()->assigned_member_id);
        $this->assertNotNull($tomorrowReq->fresh()->scheduled_release_at);
    }

    public function test_honors_jev_high_confidence_throttle_to_digest_during_daytime_for_non_critical_task(): void
    {
        config()->set('services.jev.api_key', 'test-jev-key');
        config()->set('services.jev.endpoint', 'https://api.typesafe.ai/v1/systemone');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'simulated_clock' => '15:00',
        ]);
        $frontend = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Nadia Frontend',
            'department' => 'IT',
            'role_title' => 'Frontend Developer',
            'skills' => ['frontend', 'css'],
            'active_load_pct' => 24,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://api.typesafe.ai/v1/systemone' => \Illuminate\Support\Facades\Http::response([
                'answers' => [
                    'is_critical_blocker' => ['noul' => 0.08],
                    'violates_recovery_boundary' => ['noul' => 0.20],
                    'is_sticky_revision' => ['noul' => 0.10],
                    'cognitive_load_impact' => ['score' => 0.4],
                    'recommended_domain' => [
                        'choice' => 'IT',
                        'probabilities' => ['IT' => 0.90],
                    ],
                    'recommended_action' => [
                        'choice' => 'throttle_to_digest',
                        'probabilities' => ['throttle_to_digest' => 0.82, 'allow' => 0.14],
                    ],
                    'selected_member_id' => [
                        'choice' => 'member_'.$frontend->id,
                        'probabilities' => ['member_'.$frontend->id => 0.88],
                    ],
                ],
            ], 200),
        ]);

        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Rapikan jarak ikon di halaman FAQ',
            'description' => 'Perubahan kosmetik ringan saja.',
        ]);

        $log = app(CircuitBreakerEngine::class)->routeTicket($ticket);
        $this->assertSame(DecisionAction::THROTTLE, $log->action);
        $this->assertSame(TicketStatus::QUEUED_DIGEST, $ticket->fresh()->status);
    }
}
