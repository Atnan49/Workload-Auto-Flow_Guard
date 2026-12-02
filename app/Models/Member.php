<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat Eloquent Model: App\Models\Member
 * - Gunakan #[Fillable([...])] untuk semua kolom members.
 * - Casts: department => Department::class, circuit_state => CircuitState::class,
 *          skills => array, is_standby => boolean, active_load_pct => integer,
 *          deep_focus_until => datetime, cooldown_until => datetime,
 *          circuit_tripped_until => datetime.
 * - Relasi: workspace(): BelongsTo(Workspace), user(): BelongsTo(User),
 *           assignedTickets(): HasMany(Ticket, 'assigned_member_id'),
 *           protectedLogs(): HasMany(DecisionLog, 'protected_member_id').
 */
