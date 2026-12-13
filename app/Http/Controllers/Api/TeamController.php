<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('tag'))) {
            $request->merge(['tag' => strtoupper(trim($request->input('tag')))]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:teams,name',
            'tag' => 'required|string|max:10|unique:teams,tag',
            'logo_url' => 'nullable|string|url',
        ]);

        $user = $request->user();

        $team = DB::transaction(function () use ($validated, $user) {
            $team = Team::create([
                'name' => $validated['name'],
                'slug' => $this->uniqueSlug($validated['name']),
                'tag' => $validated['tag'],
                'logo_url' => $validated['logo_url'] ?? null,
                'user_id' => $user->id,
            ]);

            $team->members()->attach($user->id, ['role' => 'captain']);

            return $team;
        });

        return response()->json([
            'message' => 'The team has been successfully created!',
            'team' => $team->load('captain:id,name', 'members:id,name'),
        ], 201);
    }

    public function invite(Request $request, Team $team): JsonResponse
    {
        if ($team->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Only the captain can send invitations.'], 403);
        }

        $validated = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $targetUserId = (int) $validated['user_id'];

        if ($targetUserId === $request->user()->id) {
            return response()->json(['message' => 'You cannot invite yourself.'], 422);
        }

        if ($team->members()->where('users.id', $targetUserId)->exists()) {
            return response()->json(['message' => 'The user is already a member of this team.'], 422);
        }

        $alreadyInvited = $team->invitations()
            ->where('user_id', $targetUserId)
            ->where('status', 'pending')
            ->exists();

        if ($alreadyInvited) {
            return response()->json(['message' => 'This user already has a pending invitation.'], 422);
        }

        $invitation = TeamInvitation::create([
            'team_id' => $team->id,
            'user_id' => $targetUserId,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'The invitation has been sent successfully!',
            'invitation' => $invitation,
        ], 201);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'team';
        $slug = $base;
        $i = 2;

        while (Team::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}