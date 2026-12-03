
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('name', 100);
            $table->string('role_title', 80);
            $table->string('department', 24);
            $table->json('skills');
            $table->boolean('is_standby')->default(false);
            $table->string('shift_start', 5)->nullable();
            $table->string('shift_end', 5)->nullable();
            $table->unsignedTinyInteger('active_load_pct')->default(0);
            $table->string('circuit_state', 16)->default('CLOSED');
            $table->timestamp('deep_focus_until')->nullable();
            $table->timestamp('cooldown_until')->nullable();
            $table->timestamp('circuit_tripped_until')->nullable();
            $table->unsignedTinyInteger('late_night_count_48h')->default(0);
            $table->unsignedInteger('protected_count')->default(0);
            $table->timestamps();
            $table->index(['workspace_id', 'circuit_state']);
            $table->index(['workspace_id', 'department']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
