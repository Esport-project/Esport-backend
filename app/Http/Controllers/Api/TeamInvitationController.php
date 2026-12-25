<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\InvitationStatus;
use App\Http\Requests\Team\StoreInvitationRequest;
use App\Http\Resources\InvitationResource;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class TeamInvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, Team $team): JsonResponse
    {
        abort_if($team->captain_id !== $request->user()->id, 403, 'Only the captain can send invitations.');

        $users = User::where('name', $request->validated('username'))->get();

        if ($users->isEmpty()) {
            throw ValidationException::withMessages(['username' => ['User not found.']]);
        }

        if ($users->count() > 1) {
            throw ValidationException::withMessages(['username' => ['More than one user has this name.']]);
        }

        $invitee = $users->first();

        if ($team->members()->where('users.id', $invitee->id)->exists()) {
            throw ValidationException::withMessages(['username' => ['The user is already in the team.']]);
        }

        $alreadyInvited = $team->invitations()
            ->where('user_id', $invitee->id)
            ->where('status', InvitationStatus::Pending->value)
            ->exists();

        if ($alreadyInvited) {
            throw ValidationException::withMessages(['username' => ['This user already has a pending invitation.']]);
        }

        $invitation = $team->invitations()->create([
            'user_id' => $invitee->id,
            'status' => InvitationStatus::Pending,
        ]);

        return InvitationResource::make($invitation->load('team', 'user'))
            ->response()
            ->setStatusCode(201);
    }
}
