
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('tracking_code', 24)->unique();
            $table->string('source', 24);
            $table->string('ticket_type', 24);
            $table->string('title', 180);
            $table->text('description');
            $table->string('reporter_name', 100)->nullable();
            $table->string('reporter_contact', 100)->nullable();
            $table->text('cs_notes')->nullable();
            $table->foreignId('parent_ticket_id')
                ->nullable()
                ->constrained('tickets')
                ->nullOnDelete();
            $table->string('status', 24);
            $table->foreignId('assigned_member_id')
                ->nullable()
                ->constrained('members')
                ->nullOnDelete();
            $table->unsignedTinyInteger('cognitive_weight')->default(2);
            $table->timestamp('scheduled_release_at')->nullable();
            $table->text('resolution_note')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['workspace_id', 'status']);
            $table->index(['assigned_member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
