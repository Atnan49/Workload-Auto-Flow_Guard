<?php

namespace App\Models;

use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'workspace_id',
    'tracking_code',
    'source',
    'ticket_type',
    'title',
    'description',
    'reporter_name',
    'reporter_contact',
    'cs_notes',
    'parent_ticket_id',
    'status',
    'assigned_member_id',
    'cognitive_weight',
    'scheduled_release_at',
    'resolution_note',
    'started_at',
    'resolved_at',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;
    protected function casts(): array
    {
        return [
            'source' => TicketSource::class,
            'ticket_type' => TicketType::class,
            'status' => TicketStatus::class,
            'cognitive_weight' => 'integer',
            'scheduled_release_at' => 'datetime',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function assignedMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'assigned_member_id');
    }

    public function parentTicket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'parent_ticket_id');
    }

    public function childRevisions(): HasMany
    {
        return $this->hasMany(Ticket::class, 'parent_ticket_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    public function decisionLogs(): HasMany
    {
        return $this->hasMany(DecisionLog::class);
    }

    public static function generateTrackingCode(): string
    {
        do {
            $code = 'WAF-' . Str::upper(Str::random(6));
        } while (static::where('tracking_code', $code)->exists());

        return $code;
    }
}
