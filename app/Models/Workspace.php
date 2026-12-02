<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat Eloquent Model: App\Models\Workspace
 * - Gunakan atribut Laravel 13 #[Fillable([...])] untuk semua kolom workspaces.
 * - Casts: is_demo => boolean, demo_template => boolean, amber_threshold => integer,
 *          red_threshold => integer, cooldown_minutes => integer.
 * - Relasi: owner(): BelongsTo(User), members(): HasMany(Member),
 *           tickets(): HasMany(Ticket), decisionLogs(): HasMany(DecisionLog).
 */
