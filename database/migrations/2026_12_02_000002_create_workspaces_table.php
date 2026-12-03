
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 64)->unique();
            $table->boolean('is_demo')->default(false);
            $table->boolean('demo_template')->default(false);
            $table->string('work_start', 5)->default('09:00');
            $table->string('work_end', 5)->default('18:00');
            $table->string('timezone', 40)->default('Asia/Jakarta');
            $table->string('simulated_clock', 5)->nullable();
            $table->unsignedTinyInteger('amber_threshold')->default(65);
            $table->unsignedTinyInteger('red_threshold')->default(85);
            $table->unsignedSmallInteger('cooldown_minutes')->default(30);
            $table->string('webhook_secret', 64);
            $table->timestamps();
            $table->index([
                'is_demo',
                'demo_template',
                'created_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspaces');
    }
};
