<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\TicketType;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use App\Services\JevDecisionService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JevDecisionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_parses_typesafe_systemone_response_and_calculates_composite_confidence(): void
    {
        config()->set('services.jev.api_key', 'test-jev-key');
        config()->set('services.jev.endpoint', 'https://api.typesafe.ai/v1/systemone');
        config()->set('services.jev.timeout_ms', 3000);

        $workspace = Workspace::factory()->create();
        $member = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'skills' => ['backend', 'payment'],
        ]);
        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Checkout payment gateway error 500',
        ]);

        Http::fake([
            'https://api.typesafe.ai/v1/systemone' => Http::response([
                'answers' => [
                    'is_critical_blocker' => ['noul' => 0.92],
                    'violates_recovery_boundary' => ['noul' => 0.12],
                    'is_sticky_revision' => ['noul' => 0.08],
                    'cognitive_load_impact' => [
                        'score' => 3.2,
                        'probabilities' => [0.02, 0.05, 0.13, 0.60, 0.20],
                    ],
                    'recommended_domain' => [
                        'choice' => 'IT',
                        'probabilities' => ['IT' => 0.90, 'CS' => 0.05, 'Operations' => 0.03, 'Finance' => 0.01, 'Creative' => 0.01],
                    ],
                    'recommended_action' => [
                        'choice' => 'allow',
                        'probabilities' => ['allow' => 0.85, 'throttle_to_digest' => 0.05, 'reroute_to_peer' => 0.07, 'trip_circuit_breaker' => 0.03],
                    ],
                    'selected_member_id' => [
                        'choice' => 'member_'.$member->id,
                        'probabilities' => ['member_'.$member->id => 0.88, 'none' => 0.12],
                    ],
                ],
            ], 200),
        ]);

        $service = app(JevDecisionService::class);
        $result = $service->evaluate(
            $workspace,
            $ticket,
            collect([$member]),
            CarbonImmutable::parse('2026-12-07 10:30:00', 'Asia/Jakarta')
        );

        // confidence = round(0.5*0.85 + 0.3*0.90 + 0.2*(abs(0.92-0.5)*2), 3)
        //            = round(0.425 + 0.270 + 0.168, 3) = 0.863
        $this->assertSame(DecisionSource::JEV, $result->source);
        $this->assertSame(4, $result->cognitiveWeight); // clamp(round(3.2)+1, 1, 5)
        $this->assertSame('IT', $result->recommendedDomain);
        $this->assertSame('allow', $result->recommendedAction);
        $this->assertSame($member->id, $result->selectedMemberId);
        $this->assertEqualsWithDelta(0.863, $result->confidence, 0.001);

        Http::assertSent(function ($request): bool {
            $data = $request->data();

            return is_string($data['state'] ?? null)
                && isset($data['questions']['is_critical_blocker']['instructions'])
                && isset($data['questions']['is_critical_blocker']['criteria']['true'])
                && isset($data['questions']['cognitive_load_impact']['instructions'])
                && array_is_list($data['questions']['cognitive_load_impact']['criteria'] ?? []);
        });
    }

    public function test_falls_back_cleanly_on_http_error_or_missing_api_key(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create();
        $member = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::CREATIVE,
            'skills' => ['ui', 'banner'],
        ]);
        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Urgent banget ganti warna banner promo',
            'description' => 'Tolong ubah warna banner jadi biru malam ini.',
        ]);

        $service = app(JevDecisionService::class);
        $nightTime = CarbonImmutable::parse('2026-12-07 22:30:00', 'Asia/Jakarta');

        $fallbackNoKey = $service->evaluate($workspace, $ticket, collect([$member]), $nightTime);
        $this->assertSame(DecisionSource::FALLBACK, $fallbackNoKey->source);
        $this->assertSame('Creative', $fallbackNoKey->recommendedDomain);
        $this->assertLessThan(0.5, $fallbackNoKey->criticalBlockerProb);
        $this->assertGreaterThanOrEqual(0.7, $fallbackNoKey->recoveryViolationProb);

        // Now test HTTP 500 fallback
        config()->set('services.jev.api_key', 'test-jev-key');
        config()->set('services.jev.endpoint', 'https://api.typesafe.ai/v1/systemone');
        Http::fake([
            'https://api.typesafe.ai/v1/systemone' => Http::response(['error' => 'upstream down'], 500),
        ]);

        $fallbackHttp = $service->evaluate($workspace, $ticket, collect([$member]), $nightTime);
        $this->assertSame(DecisionSource::FALLBACK, $fallbackHttp->source);
    }

    public function test_builds_dynamic_domain_criteria_and_routes_custom_non_it_categories(): void
    {
        config()->set('services.jev.api_key', 'test-jev-key');
        config()->set('services.jev.endpoint', 'https://api.typesafe.ai/v1/systemone');

        $workspace = Workspace::factory()->create();
        $farmasi = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => 'Farmasi',
            'role_title' => 'Apoteker',
            'skills' => ['obat', 'resep', 'stok'],
        ]);
        $gudang = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => 'Gudang',
            'role_title' => 'Staff Logistik',
            'skills' => ['pengiriman', 'packing', 'kurir'],
        ]);
        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Stok habis obat antibiotik darurat di Farmasi',
            'description' => 'Resep pasien tidak bisa ditebus karena stok obat kosong.',
        ]);

        Http::fake([
            'https://api.typesafe.ai/v1/systemone' => Http::response([
                'answers' => [
                    'is_critical_blocker' => ['noul' => 0.91],
                    'violates_recovery_boundary' => ['noul' => 0.10],
                    'is_sticky_revision' => ['noul' => 0.05],
                    'cognitive_load_impact' => ['score' => 3.0],
                    'recommended_domain' => [
                        'choice' => 'Farmasi',
                        'probabilities' => ['Farmasi' => 0.94, 'Gudang' => 0.06],
                    ],
                    'recommended_action' => [
                        'choice' => 'allow',
                        'probabilities' => ['allow' => 0.90],
                    ],
                    'selected_member_id' => [
                        'choice' => 'member_'.$farmasi->id,
                        'probabilities' => ['member_'.$farmasi->id => 0.93],
                    ],
                ],
            ], 200),
        ]);

        $result = app(JevDecisionService::class)->evaluate(
            $workspace,
            $ticket,
            collect([$farmasi, $gudang]),
            CarbonImmutable::parse('2026-12-07 10:30:00', 'Asia/Jakarta')
        );

        $this->assertSame('Farmasi', $result->recommendedDomain);
        $this->assertSame($farmasi->id, $result->selectedMemberId);

        Http::assertSent(function ($request): bool {
            $criteria = $request->data()['questions']['recommended_domain']['criteria'] ?? [];

            return isset($criteria['Farmasi'], $criteria['Gudang']) && ! isset($criteria['IT']);
        });
    }

    public function test_jev_prompt_includes_role_title_standby_info_and_resolves_best_member_when_jev_picks_none_or_low_confidence(): void
    {
        config()->set('services.jev.api_key', 'test-jev-key');
        config()->set('services.jev.endpoint', 'https://api.typesafe.ai/v1/systemone');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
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
        $backend = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Backend Engineer',
            'department' => 'IT',
            'role_title' => 'Backend Engineer',
            'skills' => ['backend', 'api', 'database'],
            'is_standby' => false,
            'active_load_pct' => 0,
        ]);
        $standby = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Standby',
            'department' => 'IT',
            'role_title' => 'Standby Support',
            'skills' => ['troubleshooting', 'support'],
            'is_standby' => true,
            'active_load_pct' => 0,
        ]);

        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'ticket_type' => TicketType::BUG,
            'title' => 'Bug endpoint API autentikasi gagal simpan ke database',
            'description' => 'Backend API mengembalikan error saat memproses data.',
        ]);

        // Simulate actual low-confidence jev-1.14.0 response where choice='none' and Standby slightly edges out Backend
        Http::fake([
            'https://api.typesafe.ai/v1/systemone' => Http::response([
                'answers' => [
                    'is_critical_blocker' => ['noul' => 0.12],
                    'violates_recovery_boundary' => ['noul' => 0.04],
                    'is_sticky_revision' => ['noul' => 0.09],
                    'cognitive_load_impact' => ['score' => 1.5],
                    'recommended_domain' => [
                        'choice' => 'Creative',
                        'probabilities' => ['IT' => 0.48, 'CS' => 0.0, 'Operations' => 0.0, 'Creative' => 0.52],
                    ],
                    'recommended_action' => [
                        'choice' => 'allow',
                        'probabilities' => ['allow' => 0.42, 'throttle_to_digest' => 0.23, 'reroute_to_peer' => 0.17, 'trip_circuit_breaker' => 0.18],
                    ],
                    'selected_member_id' => [
                        'choice' => 'none',
                        'probabilities' => [
                            'none' => 0.38,
                            'member_'.$lead->id => 0.03,
                            'member_'.$cs->id => 0.01,
                            'member_'.$backend->id => 0.24,
                            'member_'.$standby->id => 0.34,
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(JevDecisionService::class)->evaluate(
            $workspace,
            $ticket,
            collect([$lead, $cs, $backend, $standby]),
            CarbonImmutable::parse('2026-12-08 10:22:00', 'Asia/Jakarta')
        );

        // Prompt must include role_title, shift/standby role, and omit 'none' when available members exist
        Http::assertSent(function ($request) use ($backend, $standby): bool {
            $state = (string) ($request->data()['state'] ?? '');
            $memberCriteria = $request->data()['questions']['selected_member_id']['criteria'] ?? [];

            return str_contains($state, 'role=Backend Engineer')
                && ! array_key_exists('none', $memberCriteria)
                && str_contains((string) ($memberCriteria['member_'.$backend->id] ?? ''), 'Backend Engineer')
                && str_contains((string) ($memberCriteria['member_'.$standby->id] ?? ''), 'standby');
        });

        // Must pick existing IT domain and regular daytime Backend Engineer (NOT null, NOT Operations, NOT Standby)
        $this->assertSame('IT', $result->recommendedDomain);
        $this->assertSame($backend->id, $result->selectedMemberId);
    }
}
