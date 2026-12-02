<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * INSTRUKSI FAQIH (Branch: feat/database-schema)
         * -------------------------------------------------------------------
         * Buat tabel `decision_logs` (audit transparan skor Jev & override manusia):
         * - id()
         * - foreignId('workspace_id')->constrained()->cascadeOnDelete()
         * - foreignId('ticket_id')->constrained()->cascadeOnDelete()
         * - string('decision_source', 16)        // jev | fallback
         * - string('action', 24)                 // ALLOW | THROTTLE | REROUTE | TRIP_CIRCUIT | ESCALATE_LEAD
         * - foreignId('target_member_id')->nullable()->constrained('members')->nullOnDelete()
         * - foreignId('protected_member_id')->nullable()->constrained('members')->nullOnDelete()
         * - decimal('critical_blocker_prob', 4, 3)
         * - decimal('recovery_violation_prob', 4, 3)
         * - unsignedTinyInteger('cognitive_impact_score')
         * - decimal('sticky_revision_prob', 4, 3)
         * - decimal('confidence', 4, 3)
         * - json('raw_response')
         * - json('state_snapshot')
         * - string('reason_summary', 500)
         * - foreignId('overridden_by_user_id')->nullable()->constrained('users')->nullOnDelete()
         * - text('override_reason')->nullable()
         * - timestamp('overridden_at')->nullable()
         * - timestamps()
         * - index(['workspace_id', 'action'])
         * - index(['workspace_id', 'created_at'])
         */
    }

    public function down(): void
    {
        /*
         * INSTRUKSI FAQIH:
         * - Schema::dropIfExists('decision_logs');
         */
    }
};
