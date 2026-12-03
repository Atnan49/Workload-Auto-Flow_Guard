
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decision_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('ticket_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('decision_source', 16);
            $table->string('action', 24);
            $table->foreignId('target_member_id')
                ->nullable()
                ->constrained('members')
                ->nullOnDelete();
            $table->foreignId('protected_member_id')
                ->nullable()
                ->constrained('members')
                ->nullOnDelete();
            $table->decimal('critical_blocker_prob', 4, 3);
            $table->decimal('recovery_violation_prob', 4, 3);
            $table->unsignedTinyInteger('cognitive_impact_score');
            $table->decimal('sticky_revision_prob', 4, 3);
            $table->decimal('confidence', 4, 3);
            $table->json('raw_response');
            $table->json('state_snapshot');
            $table->string('reason_summary', 500);
            $table->foreignId('overridden_by_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('override_reason')->nullable();
            $table->timestamp('overridden_at')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'action']);
            $table->index(['workspace_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decision_logs');
    }
};
