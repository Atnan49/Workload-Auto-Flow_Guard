<?php

namespace Database\Factories;

use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(6)),
            'work_start' => '09:00',
            'work_end' => '18:00',
            'amber_threshold' => 65,
            'red_threshold' => 85,
            'cooldown_minutes' => 30,
            'webhook_secret' => Str::random(64),
        ];
    }
}
