<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat Eloquent Model: App\Models\DecisionLog
 * - Gunakan #[Fillable([...])] untuk semua kolom decision_logs.
 * - Casts: decision_source => DecisionSource::class, action => DecisionAction::class,
 *          critical_blocker_prob => float, recovery_violation_prob => float,
 *          cognitive_impact_score => integer, sticky_revision_prob => float,
 *          confidence => float, raw_response => array, state_snapshot => array,
 *          overridden_at => datetime.
 * - Relasi: workspace(): BelongsTo, ticket(): BelongsTo,
 *           targetMember(): BelongsTo(Member, 'target_member_id'),
 *           protectedMember(): BelongsTo(Member, 'protected_member_id'),
 *           overriddenBy(): BelongsTo(User, 'overridden_by_user_id').
 */
