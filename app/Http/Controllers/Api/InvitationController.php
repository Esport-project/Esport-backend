<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Enums\InvitationStatus;
use App\Http\Resources\InvitationResource;
use App\Models\TeamInvitation;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;


class InvitationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $invitations = TeamInvitation::where('user_id', $request->user()->id)
            ->with('team')
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('id')
            ->get();

        return InvitationResource::collection($invitations);
    }

    public function accept(Request $request, TeamInvitation $invitation): InvitationResource
    {
        $this->ensureCanAnswer($request, $invitation);

        DB::transaction(function () use ($invitation) {
            $invitation->update(['status' => InvitationStatus::Accepted]);

            $team = $invitation->team;

            if (! $team->members()->where('users.id', $invitation->user_id)->exists()) {
                $team->members()->attach($invitation->user_id, ['role' => 'member']);
            }
        });

        return InvitationResource::make($invitation->load('team'));
    }

    public function decline(Request $request, TeamInvitation $invitation): InvitationResource
    {
        $this->ensureCanAnswer($request, $invitation);

        $invitation->update(['status' => InvitationStatus::Declined]);

        return InvitationResource::make($invitation->load('team'));
    }

    private function ensureCanAnswer(Request $request, TeamInvitation $invitation): void
    {
        abort_if($invitation->user_id !== $request->user()->id, 403, 'This invitation is not addressed to you.');
        abort_if($invitation->status !== InvitationStatus::Pending, 409, 'This invitation has already been answered.');
    }
}
