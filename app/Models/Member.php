<?php

namespace App\Models;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\MemberAvailability;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'workspace_id',
    'user_id',
    'name',
    'role_title',
    'department',
    'skills',
    'is_standby',
    'shift_start',
    'shift_end',
    'active_load_pct',
    'circuit_state',
    'availability_status',
    'availability_note',
    'availability_updated_at',
    'deep_focus_until',
    'cooldown_until',
    'circuit_tripped_until',
    'late_night_count_48h',
    'protected_count',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'circuit_state' => CircuitState::class,
            'availability_status' => MemberAvailability::class,
            'skills' => 'array',
            'is_standby' => 'boolean',
            'active_load_pct' => 'integer',
            'availability_updated_at' => 'datetime',
            'deep_focus_until' => 'datetime',
            'cooldown_until' => 'datetime',
            'circuit_tripped_until' => 'datetime',
            'late_night_count_48h' => 'integer',
            'protected_count' => 'integer',
        ];
    }

    /**
     * @return Attribute<string, string|Department>
     */
    protected function department(): Attribute
    {
        return Attribute::make(
            get: fn (string|Department|null $value): string => $value instanceof Department
                ? $value->value
                : (trim((string) $value) !== '' ? trim((string) $value) : Department::OPERATIONS->value),
            set: fn (string|Department $value): string => Department::normalize($value),
        )->withoutObjectCaching();
    }

    public function isAvailable(): bool
    {
        return ($this->availability_status ?? MemberAvailability::AVAILABLE)->isAvailable();
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_member_id');
    }

    public function protectedLogs(): HasMany
    {
        return $this->hasMany(DecisionLog::class, 'protected_member_id');
    }
}
