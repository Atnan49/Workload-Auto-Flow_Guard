<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TicketType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebhookIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:5000'],
            'ticket_type' => ['nullable', Rule::in(array_column(TicketType::cases(), 'value'))],
            'reporter_name' => ['nullable', 'string', 'max:100'],
            'reporter_contact' => ['nullable', 'string', 'max:100'],
            'parent_tracking_code' => ['nullable', 'string', 'max:24'],
        ];
    }
}
