<?php

namespace App\Models;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Competition extends Model
{
    use HasFactory;

    protected $fillable = [
        'game_id',
        'organizer_id',
        'name',
        'format',
        'status',
        'min_teams',
        'max_teams',
        'registration_ends_at',
        'starts_at',
        'rules',
    ];

    protected function casts(): array
    {
        return [
            'format' => CompetitionFormat::class,
            'status' => CompetitionStatus::class,
            'rules' => 'array',
            'registration_ends_at' => 'datetime',
            'starts_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function competitionTeams(): HasMany
    {
        return $this->hasMany(CompetitionTeam::class);
    }
    
    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class);
    }

    public function scopeAwaitingLeagueSchedule(Builder $query): Builder
    {
        return $query
            ->where('format', CompetitionFormat::League->value)
            ->where('status', CompetitionStatus::RegistrationOpen->value)
            ->where('registration_ends_at', '<=', now())
            ->whereDoesntHave('matches');
    }

    public function registeredTeamIds(): array
    {
        return $this->competitionTeams()
            ->where('status', '!=', 'rejected')
            ->pluck('team_id')
            ->all();
    }
}