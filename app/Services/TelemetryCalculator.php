<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\TelemetryCalculator
 * Method wajib:
 * - effectiveNow(Workspace $workspace, ?CarbonInterface $overrideNow = null): CarbonImmutable
 *   (prioritaskan $workspace->simulated_clock jika terisi, contoh '10:30' atau '22:30')
 * - isWithinWorkHours(Workspace $workspace, Member $member, CarbonInterface $at): bool
 * - recomputeMember(Member $member, ?CarbonInterface $at = null): Member
 *   Rumus:
 *   - wip_points = sum(cognitive_weight * 12) untuk tiket status assigned / in_progress
 *   - focus_buffer = +15 jika ada tiket in_progress atau deep_focus_until > now
 *   - fatigue_penalty = (late_night_count_48h * 10) + (cooldown_until > now ? 20 : 0)
 *   - active_load_pct = min(100, wip_points + focus_buffer + fatigue_penalty)
 *   - circuit_state: OPEN jika circuit_tripped_until > now || load >= red_threshold || (cooldown && load >= 50);
 *     HALF-OPEN jika load >= amber_threshold || deep_focus || cooldown; selain itu CLOSED.
 */
