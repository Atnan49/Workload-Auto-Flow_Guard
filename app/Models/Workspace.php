<?php

namespace App\Models;

use Database\Factories\WorkspaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'owner_user_id',
    'name',
    'slug',
    'is_demo',
    'demo_template',
    'work_start',
    'work_end',
    'timezone',
    'simulated_clock',
    'amber_threshold',
    'red_threshold',
    'cooldown_minutes',
    'webhook_secret',
])]
class Workspace extends Model
{
    /** @use HasFactory<WorkspaceFactory> */
    use HasFactory;
    protected function casts(): array
    {
        return [
            'is_demo' => 'boolean',
            'demo_template' => 'boolean',
            'amber_threshold' => 'integer',
            'red_threshold' => 'integer',
            'cooldown_minutes' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function decisionLogs(): HasMany
    {
        return $this->hasMany(DecisionLog::class);
    }

    /**
     * Unique categories/departments currently used by members of this workspace.
     *
     * @return list<string>
     */
    public function departmentNames(): array
    {
        return $this->members()
            ->orderBy('id')
            ->pluck('department')
            ->filter(fn (?string $dept): bool => trim((string) $dept) !== '')
            ->unique(fn (string $dept): string => mb_strtolower($dept))
            ->values()
            ->all();
    }

    /**
     * Suggested categories combining workspace custom categories and default presets.
     *
     * @return list<string>
     */
    public function departmentSuggestions(): array
    {
        return collect($this->departmentNames())
            ->merge(\App\Enums\Department::presets())
            ->unique(fn (string $dept): string => mb_strtolower($dept))
            ->values()
            ->all();
    }
}