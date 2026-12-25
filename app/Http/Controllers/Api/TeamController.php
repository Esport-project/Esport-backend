<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Resources\TeamResource;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TeamController extends Controller
{
    public function store(StoreTeamRequest $request): JsonResponse
    {
        $data = $request->validated();
        $captain = $request->user();

        $team = DB::transaction(function () use ($data, $captain) {
            $team = Team::create([
                'name' => $data['name'],
                'short_name' => $data['tag'],
                'logo' => $data['logo'] ?? null,
                'captain_id' => $captain->id,
            ]);

            $team->members()->attach($captain->id, ['role' => 'captain']);

            return $team;
        });

        return TeamResource::make($team->load('members'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Team $team): TeamResource
    {
        return TeamResource::make($team->load('members', 'competitions'));
    }
}