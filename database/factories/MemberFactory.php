<?php

namespace Database\Factories;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Models\Member;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'name' => fake()->name(),
            'role_title' => fake()->jobTitle(),
            'department' => fake()->randomElement(Department::cases()),
            'skills' => fake()->randomElements([
                'frontend',
                'backend',
                'database',
                'networking',
                'design',
                'testing',
                'support',
            ], fake()->numberBetween(1, 4)),
            'is_standby' => false,
            'active_load_pct' => 0,
            'circuit_state' => CircuitState::CLOSED,
            'late_night_count_48h' => 0,
            'protected_count' => 0,
        ];
    }
}
