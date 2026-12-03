<?php

namespace App\Models;

use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workspace_id',
    'ticket_id',
    'decision_source',
    'action',
    'target_member_id',
    'protected_member_id',
    'critical_blocker_prob',
    'recovery_violation_prob',
    'cognitive_impact_score',
    'sticky_revision_prob',
    'confidence',
    'raw_response',
    'state_snapshot',
    'reason_summary',
    'overridden_by_user_id',
    'override_reason',
    'overridden_at',
])]
class DecisionLog extends Model
{
    protected function casts(): array
    {
        return [
            'decision_source' => DecisionSource::class,
            'action' => DecisionAction::class,
            'critical_blocker_prob' => 'float',
            'recovery_violation_prob' => 'float',
            'cognitive_impact_score' => 'integer',
            'sticky_revision_prob' => 'float',
            'confidence' => 'float',
            'raw_response' => 'array',
            'state_snapshot' => 'array',
            'overridden_at' => 'datetime',
        ];
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function targetMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'target_member_id');
    }

    public function protectedMember(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'protected_member_id');
    }

    public function overriddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'overridden_by_user_id');
    }
}