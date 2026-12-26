<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\JevEvaluationResult;
use App\Enums\CircuitState;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\MemberAvailability;
use App\Enums\TicketType;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DeterministicFallbackEvaluator
{
    /**
     * Bilingual specialization concept profiles bridging natural reporter phrasing to staff roles/skills.
     *
     * @var array<string, array{member_markers: array<int, string>, ticket_pattern: string, label: string}>
     */
    private const SPECIALTY_PROFILES = [
        'frontend' => [
            'member_markers' => ['frontend', 'front end', 'react', 'vue', 'angular', 'nextjs', 'svelte', 'tailwind', 'css', 'html', 'blade', 'ui', 'ux', 'mobile', 'flutter', 'android', 'ios'],
            'ticket_pattern' => '/\b(tampilan|tombol|button|layout|halaman|responsif|responsive|kepotong|berantakan|geser|css|html|react|vue|tailwind|animasi|navbar|sidebar|modal|popup|dark mode|layar|ponsel|mobile|hp|frontend|front end|ui)\b/u',
            'label' => 'frontend/UI',
        ],
        'backend' => [
            'member_markers' => ['backend', 'back end', 'api', 'database', 'db', 'sql', 'mysql', 'mariadb', 'postgres', 'laravel', 'php', 'node', 'golang', 'python', 'server', 'devops', 'webhook', 'auth', 'payment'],
            'ticket_pattern' => '/\b(api|endpoint|database|query|sql|server|backend|back end|error\s*500|500|504|timeout|tidak tersimpan|gagal simpan|gagal bayar|gagal merespons|pembayaran|checkout|callback|webhook|auth|autentikasi|login gagal|token|session|migrasi|sinkronisasi|cron|queue|cache|redis|crash|exception)\b/u',
            'label' => 'backend/API',
        ],
        'design' => [
            'member_markers' => ['desain', 'design', 'designer', 'creative', 'kreatif', 'figma', 'grafis', 'graphic', 'banner', 'ilustrasi', 'video', 'konten', 'branding'],
            'ticket_pattern' => '/\b(desain|design|banner|poster|brosur|logo|warna|ilustrasi|aset visual|visual|katalog|promosi|promo|instagram|sosmed|konten|video|tipografi|font|grafis|figma)\b/u',
            'label' => 'desain/visual',
        ],
        'cs' => [
            'member_markers' => ['cs', 'customer service', 'customer support', 'support', 'komplain', 'helpdesk', 'layanan'],
            'ticket_pattern' => '/\b(pelanggan|komplain|keluhan|pesanan|order|refund|retur|voucher|aktivasi|bantuan|cs|customer service|whatsapp|chat|telepon)\b/u',
            'label' => 'layanan CS',
        ],
        'finance' => [
            'member_markers' => ['finance', 'keuangan', 'accounting', 'akuntansi', 'pajak', 'billing', 'kasir'],
            'ticket_pattern' => '/\b(invoice|tagihan|faktur|pajak|rekonsiliasi|pembukuan|keuangan|finance|gaji|payroll|laporan keuangan|kwitansi)\b/u',
            'label' => 'keuangan',
        ],
    ];

    /**
     * @param  Collection<int, Member>  $members
     */
    public function evaluate(
        Workspace $workspace,
        Ticket $ticket,
        Collection $members,
        CarbonInterface $at,
        bool $withinWorkHours,
    ): JevEvaluationResult {
        $text = $this->ticketSearchText($ticket);

        $hasCosmeticCue = preg_match('/\b(warna|banner|ganti teks|typo|margin|font|icon|spasi|footer)\b/u', $text) === 1;
        $hasDeferCue = $this->hasDeferToTomorrowCue($text);
        $hasBlockerCue = preg_match('/\b(error 500|500|504|timeout|payment|pembayaran|gagal bayar|gagal merespons|tidak tersimpan|checkout|down|outage|gagal total|kritis|database|darurat|emergency|gawat|terhenti|stok habis|kasir mati|batal kontrak)\b/u', $text) === 1;

        $isCritical = ! $hasCosmeticCue && ! $hasDeferCue && (
            $ticket->ticket_type === TicketType::INCIDENT
            || $hasBlockerCue
            || ($ticket->ticket_type === TicketType::COMPLAINT && str_contains($text, 'vip'))
        );

        $criticalProb = match (true) {
            $isCritical => 0.910,
            $hasDeferCue => 0.100,
            $hasCosmeticCue => 0.120,
            $ticket->ticket_type === TicketType::BUG => 0.420,
            default => 0.240,
        };

        $domain = $this->inferDomain($text, $ticket, $members);
        $stickyProb = $ticket->parent_ticket_id !== null
            ? 0.880
            : ($ticket->ticket_type === TicketType::REVISION ? 0.680 : 0.140);

        $weight = match (true) {
            $isCritical => 4,
            $hasDeferCue || $hasCosmeticCue => 1,
            $ticket->ticket_type === TicketType::REVISION => 2,
            $ticket->ticket_type === TicketType::BUG => 3,
            default => 2,
        };

        $recoveryProb = $withinWorkHours ? 0.140 : ($isCritical ? 0.720 : 0.890);

        $preferred = $this->pickPreferredMember($members, $domain, $ticket, $withinWorkHours, $isCritical, $text);

        $recommendedAction = match (true) {
            $hasDeferCue && $criticalProb < 0.45 => 'throttle_to_digest',
            ! $withinWorkHours && $criticalProb < 0.65 => 'throttle_to_digest',
            $preferred === null => 'trip_circuit_breaker',
            $preferred->circuit_state === CircuitState::OPEN => 'reroute_to_peer',
            default => 'allow',
        };

        $confidence = round(0.5 * 0.84 + 0.3 * 0.82 + 0.2 * (abs($criticalProb - 0.5) * 2), 3);

        return new JevEvaluationResult(
            source: DecisionSource::FALLBACK,
            criticalBlockerProb: $criticalProb,
            recoveryViolationProb: $recoveryProb,
            cognitiveWeight: $weight,
            stickyRevisionProb: $stickyProb,
            recommendedDomain: $domain,
            recommendedAction: $recommendedAction,
            selectedMemberId: $preferred?->id,
            confidence: $confidence,
            rawResponse: [
                'provider' => 'deterministic_fallback',
                'within_work_hours' => $withinWorkHours,
                'action' => $recommendedAction,
                'domain' => $domain,
            ],
            stateSnapshot: $this->buildSnapshot($workspace, $ticket, $members, $at, $withinWorkHours),
        );
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return array<string, mixed>
     */
    public function buildSnapshot(
        Workspace $workspace,
        Ticket $ticket,
        Collection $members,
        CarbonInterface $at,
        bool $withinWorkHours,
    ): array {
        return [
            'workspace_slug' => $workspace->slug,
            'effective_time' => $at->format('Y-m-d H:i'),
            'simulated_clock' => $workspace->simulated_clock,
            'within_work_hours' => $withinWorkHours,
            'ticket_type' => $ticket->ticket_type->value,
            'parent_ticket_id' => $ticket->parent_ticket_id,
            'members' => $members->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'department' => $member->department,
                'active_load_pct' => $member->active_load_pct,
                'circuit_state' => $member->circuit_state->value,
                'availability_status' => ($member->availability_status ?? MemberAvailability::AVAILABLE)->value,
                'is_standby' => $member->is_standby,
            ])->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function inferDomain(string $text, Ticket $ticket, Collection $members): string
    {
        $grouped = $members->groupBy('department');
        $presetDomain = $this->inferPresetDomain($text, $ticket);

        if ($grouped->isEmpty()) {
            return $presetDomain;
        }

        $bestDept = null;
        $bestScore = 0;

        foreach ($grouped as $dept => $deptMembers) {
            $deptName = trim((string) $dept);
            if ($deptName === '') {
                continue;
            }

            $score = 0;
            $deptLower = mb_strtolower($deptName);
            if (mb_strlen($deptLower) >= 2 && preg_match('/\b'.preg_quote($deptLower, '/').'\b/u', $text) === 1) {
                $score += 5;
            }

            $matchedSkills = [];
            $matchedRoleWords = [];

            $bestMemberSpecialty = 0;
            foreach ($deptMembers as $member) {
                $bestMemberSpecialty = max($bestMemberSpecialty, $this->specialtyProfileScore($member, $text));

                foreach ($member->skills ?? [] as $skill) {
                    $needle = $this->normalizePhrase((string) $skill);
                    if ($needle !== '' && ! isset($matchedSkills[$needle]) && $this->matchesSkill($text, $needle)) {
                        $matchedSkills[$needle] = true;
                        $score += 3;
                    }
                }

                foreach (preg_split('/[\s\/,\-_]+/u', mb_strtolower((string) $member->role_title)) ?: [] as $word) {
                    if (mb_strlen($word) >= 4 && ! isset($matchedRoleWords[$word]) && str_contains($text, $word)) {
                        $matchedRoleWords[$word] = true;
                        $score += 2;
                    }
                }
            }
            $score += $bestMemberSpecialty;

            if ($presetDomain !== '' && strcasecmp($deptName, $presetDomain) === 0) {
                $score += 4;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDept = $deptName;
            }
        }

        if ($bestDept !== null && $bestScore > 0) {
            return $bestDept;
        }

        // If no workspace category matched by keywords/skills, prefer preset if present, else Operations, else first member category.
        foreach ($grouped->keys() as $dept) {
            if (strcasecmp((string) $dept, $presetDomain) === 0) {
                return (string) $dept;
            }
        }

        foreach ($grouped->keys() as $dept) {
            if (strcasecmp((string) $dept, Department::OPERATIONS->value) === 0) {
                return (string) $dept;
            }
        }

        return (string) $grouped->keys()->first();
    }

    private function inferPresetDomain(string $text, Ticket $ticket): string
    {
        $hasCreativeCue = preg_match('/\b(desain|ui|banner|katalog|warna|gambar|promo|typo|font|logo|icon|margin)\b/u', $text) === 1;
        $hasTechCue = preg_match('/\b(database|query|sql|api|server|backend|endpoint|error\s*500|500|504|timeout|crash|exception|bug|deploy|cache|redis|checkout|payment\s+gateway)\b/u', $text) === 1;

        return match (true) {
            $hasCreativeCue && ! $hasTechCue => Department::CREATIVE->value,
            $hasTechCue => Department::IT->value,
            preg_match('/\b(laporan|transaksi|invoice|finance|rekonsiliasi|keuangan|pajak)\b/u', $text) === 1 => Department::FINANCE->value,
            preg_match('/\b(komplain|pesanan|voucher|refund|pelanggan|cs)\b/u', $text) === 1 || $ticket->ticket_type === TicketType::COMPLAINT => Department::CS->value,
            preg_match('/\b(operasional|vip|logistik|pengiriman|mitra)\b/u', $text) === 1 => Department::OPERATIONS->value,
            default => '',
        };
    }

    public function ticketSearchText(Ticket $ticket): string
    {
        return $this->normalizePhrase($ticket->title.' '.$ticket->description);
    }

    public function hasDeferToTomorrowCue(string $normalizedText): bool
    {
        return preg_match('/\b(bisa besok|besok saja|untuk besok|tidak mendesak|tidak buru buru|gak buru buru|ga buru buru|santai saja|kapan sempat|kalau sempat|minggu depan|nanti saja|non urgent|low priority|prioritas rendah|can wait|tomorrow)\b/u', $normalizedText) === 1;
    }

    public function memberRelevanceScore(Member $member, string $normalizedText): int
    {
        $score = 0;

        $deptLower = $this->normalizePhrase((string) $member->department);
        if (mb_strlen($deptLower) >= 2 && preg_match('/\b'.preg_quote($deptLower, '/').'\b/u', $normalizedText) === 1) {
            $score += 3;
        }

        foreach ($member->skills ?? [] as $skill) {
            $needle = $this->normalizePhrase((string) $skill);
            if ($needle !== '' && $this->matchesSkill($normalizedText, $needle)) {
                $score += 4;
            }
        }

        foreach (preg_split('/[\s\/,\-_]+/u', $this->normalizePhrase((string) $member->role_title)) ?: [] as $word) {
            if (mb_strlen($word) >= 4 && str_contains($normalizedText, $word)) {
                $score += 2;
            }
        }

        $score += $this->specialtyProfileScore($member, $normalizedText);

        return $score;
    }

    /**
     * Return concise human-readable match cues explaining why a member fits the ticket.
     *
     * @return array<int, string>
     */
    public function matchedReasons(Member $member, string $normalizedText): array
    {
        $reasons = [];

        foreach ($member->skills ?? [] as $skill) {
            $needle = $this->normalizePhrase((string) $skill);
            if ($needle !== '' && $this->matchesSkill($normalizedText, $needle)) {
                $reasons[] = (string) $skill;
            }
        }

        foreach (self::SPECIALTY_PROFILES as $profile) {
            if ($this->memberMatchesProfile($member, $profile['member_markers'])
                && preg_match($profile['ticket_pattern'], $normalizedText) === 1) {
                $reasons[] = $profile['label'];
            }
        }

        return array_slice(array_values(array_unique($reasons)), 0, 3);
    }

    private function specialtyProfileScore(Member $member, string $normalizedText): int
    {
        $score = 0;
        foreach (self::SPECIALTY_PROFILES as $profile) {
            if (! $this->memberMatchesProfile($member, $profile['member_markers'])) {
                continue;
            }
            if (preg_match_all($profile['ticket_pattern'], $normalizedText, $matches) > 0) {
                $uniqueHits = count(array_unique(array_map('mb_strtolower', $matches[0])));
                $score += min(6, 3 + $uniqueHits);
            }
        }

        return $score;
    }

    /**
     * @param  array<int, string>  $markers
     */
    private function memberMatchesProfile(Member $member, array $markers): bool
    {
        $haystack = $this->normalizePhrase(
            $member->role_title.' '.$member->department.' '.implode(' ', $member->skills ?? [])
        );

        foreach ($markers as $marker) {
            if (preg_match('/\b'.preg_quote($marker, '/').'\b/u', $haystack) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rank available members by combining domain/skill/role relevance, optional AI probabilities,
     * daytime non-standby preference, circuit health, and current load.
     *
     * @param  Collection<int, Member>  $members
     * @param  array<string, float|int>  $aiMemberProbs
     * @return Collection<int, Member>
     */
    public function rankAvailableMembers(
        Collection $members,
        string $preferredDomain,
        Ticket $ticket,
        bool $withinWorkHours,
        bool $isCritical,
        array $aiMemberProbs = [],
    ): Collection {
        $available = $members->filter(fn (Member $m): bool => $m->isAvailable());
        if ($available->isEmpty()) {
            return collect();
        }

        $text = $this->ticketSearchText($ticket);

        if (! $withinWorkHours && $isCritical) {
            return $available
                ->sortBy(fn (Member $m): array => [
                    $m->is_standby && $m->circuit_state === CircuitState::CLOSED ? 0 : 1,
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    $m->active_load_pct,
                    -$this->memberRelevanceScore($m, $text),
                    -(float) ($aiMemberProbs['member_'.$m->id] ?? 0.0),
                    $m->id,
                ])
                ->values();
        }

        return $available
            ->sortBy(function (Member $m) use ($preferredDomain, $text, $withinWorkHours, $aiMemberProbs): array {
                $relevance = $this->memberRelevanceScore($m, $text);
                $domainBonus = ($preferredDomain !== '' && strcasecmp($m->department, $preferredDomain) === 0) ? 4.0 : 0.0;
                $aiBonus = ((float) ($aiMemberProbs['member_'.$m->id] ?? 0.0)) * 6.0;
                $standbyPenalty = ($withinWorkHours && $m->is_standby) ? -3.5 : 0.0;
                $loadPenalty = -($m->active_load_pct / 40.0);
                $totalScore = $relevance + $domainBonus + $aiBonus + $standbyPenalty + $loadPenalty;

                return [
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    -round($totalScore, 4),
                    $m->active_load_pct,
                    $m->is_standby ? 1 : 0,
                    $m->id,
                ];
            })
            ->values();
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function pickPreferredMember(
        Collection $members,
        string $domain,
        Ticket $ticket,
        bool $withinWorkHours,
        bool $isCritical,
        string $text,
    ): ?Member {
        if ($ticket->parentTicket?->assignedMember && $ticket->parentTicket->assignedMember->isAvailable()) {
            return $ticket->parentTicket->assignedMember;
        }

        $available = $members->filter(fn (Member $m): bool => $m->isAvailable());
        if ($available->isEmpty()) {
            return null;
        }

        $matchesDomain = fn (Member $m): bool => strcasecmp($m->department, $domain) === 0;

        if (! $withinWorkHours && $isCritical) {
            return $available
                ->where('is_standby', true)
                ->where('circuit_state', CircuitState::CLOSED)
                ->sortBy(fn (Member $m): array => [$m->active_load_pct, -$this->skillMatchScore($m, $text), $m->id])
                ->first()
                ?? $available
                    ->filter($matchesDomain)
                    ->sortBy(fn (Member $m): array => [$m->circuit_state === CircuitState::OPEN ? 1 : 0, $m->active_load_pct, -$this->skillMatchScore($m, $text), $m->id])
                    ->first();
        }

        $domainMembers = $available->filter($matchesDomain);
        if ($domainMembers->isNotEmpty()) {
            return $domainMembers
                ->sortBy(fn (Member $m): array => [
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    -$this->skillMatchScore($m, $text),
                    $m->active_load_pct,
                    $m->is_standby ? 1 : 0,
                    $m->id,
                ])
                ->first();
        }

        $opsFallback = $available->filter(fn (Member $m): bool => strcasecmp($m->department, Department::OPERATIONS->value) === 0);
        if ($opsFallback->isNotEmpty()) {
            return $opsFallback
                ->sortBy(fn (Member $m): array => [
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    $m->active_load_pct,
                    $m->id,
                ])
                ->first();
        }

        return $available
            ->sortBy(fn (Member $m): array => [
                $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                -$this->skillMatchScore($m, $text),
                $m->active_load_pct,
                $m->id,
            ])
            ->first();
    }

    private function skillMatchScore(Member $member, string $text): int
    {
        return $this->memberRelevanceScore($member, $text);
    }

    private function normalizePhrase(string $value): string
    {
        $normalized = preg_replace('/[_\-\s]+/u', ' ', mb_strtolower(trim($value)));

        return trim((string) $normalized);
    }

    private function matchesSkill(string $normalizedText, string $normalizedSkill): bool
    {
        if (str_contains($normalizedText, $normalizedSkill)) {
            return true;
        }

        $tokens = array_values(array_filter(
            explode(' ', $normalizedSkill),
            fn (string $tok): bool => mb_strlen($tok) >= 4
        ));

        if (count($tokens) >= 2) {
            foreach ($tokens as $tok) {
                if (! str_contains($normalizedText, $tok)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }
}
