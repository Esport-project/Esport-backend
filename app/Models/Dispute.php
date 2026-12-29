<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispute extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_report_id',
        'disputed_by_team_id',
        'disputed_by_user_id',
        'comment',
        'resolution_comment',
        'resolved_by_user_id',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(MatchReport::class, 'match_report_id');
    }

    public function disputedByTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'disputed_by_team_id');
    }

    public function disputedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disputed_by_user_id');
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DisputeAttachment::class);
    }
}