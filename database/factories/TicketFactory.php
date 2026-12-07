<?php

namespace Database\Factories;

use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Ticket;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'tracking_code' => 'WAF-' . Str::upper(Str::random(4)),
            'source' => TicketSource::CUSTOMER_PORTAL,
            'ticket_type' => TicketType::BUG,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'reporter_name' => fake()->name(),
            'reporter_contact' => fake()->safeEmail(),
            'status' => TicketStatus::INTAKE,
            'cognitive_weight' => 2,
        ];
    }
}
