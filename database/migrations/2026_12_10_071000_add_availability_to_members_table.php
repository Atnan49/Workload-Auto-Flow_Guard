<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->string('availability_status', 20)->default('available')->after('circuit_state');
            $table->string('availability_note', 255)->nullable()->after('availability_status');
            $table->timestamp('availability_updated_at')->nullable()->after('availability_note');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->dropColumn([
                'availability_status',
                'availability_note',
                'availability_updated_at',
            ]);
        });
    }
};
