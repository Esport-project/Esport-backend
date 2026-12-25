<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\InvitationStatus;

class TeamInvitation extends Model
{
  use HasFactory;

    protected $fillable = ['team_id', 'user_id', 'status'];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
