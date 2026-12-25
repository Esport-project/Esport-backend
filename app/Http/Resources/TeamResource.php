<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'tag' => $this->short_name,
            'logo' => $this->logo,
            'captain_id' => $this->captain_id,
            'roster' => $this->whenLoaded('members', fn () => $this->members->map(fn ($member) => [
                'id' => $member->id,
                'name' => $member->name,
                'avatar_url' => $member->avatar,
                'role' => $member->pivot->role,
            ])->values()),
            'competitions' => $this->whenLoaded('competitions', fn () => $this->competitions->map(fn ($competition) => [
                'id' => $competition->id,
                'name' => $competition->name,
                'format' => $competition->format->value,
                'status' => $competition->status->value,
                'registration_status' => $competition->pivot->status,
            ])->values()),
        ];
    }
}
