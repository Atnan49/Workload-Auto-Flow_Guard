<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\CircuitBreakerEngine
 * Method wajib:
 * - routeTicket(Ticket $ticket): DecisionLog
 *   Jalankan di dalam DB::transaction dengan lockForUpdate pada members workspace.
 *   Urutan prioritas kebijakan (Spec 8.3):
 *   1) After-hours & blocker < 0.65 -> THROTTLE (queued_digest, protected_count++)
 *   2) After-hours & blocker >= 0.65 -> REROUTE/ALLOW ke standby/shift CLOSED, jika nihil -> ESCALATE_LEAD (escalated_lead)
 *   3) Jam kerja & sticky revision (weight <= 2, parent owner != OPEN) -> queued_break jika deep focus, atau assigned langsung
 *   4) Jam kerja load balancing: jika target OPEN/HALF-OPEN saat fokus -> REROUTE ke peer CLOSED beban terendah (protected_count++)
 *   5) Jika melewati red_threshold tanpa peer CLOSED -> TRIP_CIRCUIT (set circuit_tripped_until & cooldown_until, parkir parked_circuit atau escalated_lead)
 *   Catat ticket_events & decision_logs lalu panggil TelemetryCalculator::recomputeMember().
 * - applyManualOverride(Ticket $ticket, Member $targetMember, ?User $lead, string $reason): DecisionLog
 */
