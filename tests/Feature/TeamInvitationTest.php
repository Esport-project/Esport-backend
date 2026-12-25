<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamInvitationTest extends TestCase
{
    use RefreshDatabase;

    private function makeTeam(): Team
    {
        $team = Team::factory()->create();
        $team->members()->attach($team->captain_id, ['role' => 'captain']);

        return $team;
    }

    private function makeInvitation(Team $team, User $user, string $status = 'pending'): TeamInvitation
    {
        return TeamInvitation::create([
            'team_id' => $team->id,
            'user_id' => $user->id,
            'status' => $status,
        ]);
    }

    public function test_guest_cannot_use_invitation_endpoints(): void
    {
        $this->getJson('/api/invitations')->assertUnauthorized();
        $this->postJson('/api/invitations/1/accept')->assertUnauthorized();
    }

    public function test_captain_can_invite_user_by_username(): void
    {
        $team = $this->makeTeam();
        $invitee = User::factory()->create(['name' => 'Neo']);

        $this->actingAs($team->captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => 'Neo'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.user.id', $invitee->id);

        $this->assertDatabaseHas('team_invitations', [
            'team_id' => $team->id,
            'user_id' => $invitee->id,
            'status' => 'pending',
        ]);
    }

    public function test_non_captain_cannot_invite(): void
    {
        $team = $this->makeTeam();
        $member = User::factory()->create();
        $team->members()->attach($member->id, ['role' => 'member']);
        User::factory()->create(['name' => 'Neo']);

        $this->actingAs($member, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => 'Neo'])
            ->assertForbidden();
    }

    public function test_unknown_username_returns_validation_error(): void
    {
        $team = $this->makeTeam();

        $this->actingAs($team->captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => 'Nobody'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_ambiguous_username_returns_validation_error(): void
    {
        $team = $this->makeTeam();
        User::factory()->count(2)->create(['name' => 'Same']);

        $this->actingAs($team->captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => 'Same'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');
    }

    public function test_cannot_invite_someone_already_in_the_team(): void
    {
        $team = $this->makeTeam();
        $member = User::factory()->create(['name' => 'Trinity']);
        $team->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($team->captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => 'Trinity'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('username');

        $this->actingAs($team->captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => $team->captain->name])
            ->assertStatus(422);
    }

    public function test_cannot_send_second_pending_invitation(): void
    {
        $team = $this->makeTeam();
        $invitee = User::factory()->create(['name' => 'Neo']);
        $this->makeInvitation($team, $invitee);

        $this->actingAs($team->captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['username' => 'Neo'])
            ->assertStatus(422);

        $this->assertDatabaseCount('team_invitations', 1);
    }

    public function test_user_lists_only_own_invitations(): void
    {
        $team = $this->makeTeam();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->makeInvitation($team, $user);
        $this->makeInvitation($team, $other);

        $this->actingAs($user, 'web')
            ->getJson('/api/invitations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.team.id', $team->id);
    }

    public function test_invitations_can_be_filtered_by_status(): void
    {
        $team = $this->makeTeam();
        $otherTeam = $this->makeTeam();
        $user = User::factory()->create();
        $this->makeInvitation($team, $user, 'pending');
        $this->makeInvitation($otherTeam, $user, 'declined');

        $this->actingAs($user, 'web')
            ->getJson('/api/invitations?status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'pending');
    }

    public function test_accepting_adds_user_to_the_roster(): void
    {
        $team = $this->makeTeam();
        $user = User::factory()->create();
        $invitation = $this->makeInvitation($team, $user);

        $this->actingAs($user, 'web')
            ->postJson("/api/invitations/{$invitation->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted');

        $this->assertDatabaseHas('team_members', [
            'team_id' => $team->id,
            'user_id' => $user->id,
            'role' => 'member',
        ]);

        $this->actingAs($user, 'web')
            ->postJson("/api/invitations/{$invitation->id}/accept")
            ->assertStatus(409);
    }

    public function test_declining_does_not_add_user_to_the_roster(): void
    {
        $team = $this->makeTeam();
        $user = User::factory()->create();
        $invitation = $this->makeInvitation($team, $user);

        $this->actingAs($user, 'web')
            ->postJson("/api/invitations/{$invitation->id}/decline")
            ->assertOk()
            ->assertJsonPath('data.status', 'declined');

        $this->assertDatabaseMissing('team_members', [
            'team_id' => $team->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_user_cannot_answer_someone_elses_invitation(): void
    {
        $team = $this->makeTeam();
        $invitee = User::factory()->create();
        $stranger = User::factory()->create();
        $invitation = $this->makeInvitation($team, $invitee);

        $this->actingAs($stranger, 'web')
            ->postJson("/api/invitations/{$invitation->id}/accept")
            ->assertForbidden();
    }
}