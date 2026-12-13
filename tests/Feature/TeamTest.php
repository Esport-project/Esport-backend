<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    private function makeTeam(User $captain, array $overrides = []): Team
    {
        $team = Team::create(array_merge([
            'name' => 'Alpha',
            'slug' => 'alpha',
            'tag' => 'ALP',
            'user_id' => $captain->id,
        ], $overrides));

        $team->members()->attach($captain->id, ['role' => 'captain']);

        return $team;
    }

    public function test_guest_cannot_create_team(): void
    {
        $this->postJson('/api/teams', ['name' => 'Alpha', 'tag' => 'ALP'])
            ->assertUnauthorized();
    }

    public function test_user_can_create_team_and_becomes_captain(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', [
                'name' => 'Alpha',
                'tag' => 'alp',
                'logo_url' => 'https://example.com/logo.png',
            ])
            ->assertCreated()
            ->assertJsonPath('team.tag', 'ALP');

        $team = Team::first();

        $this->assertSame($user->id, $team->user_id);
        $this->assertDatabaseHas('team_users', [
            'team_id' => $team->id,
            'user_id' => $user->id,
            'role' => 'captain',
        ]);
    }

    public function test_tag_uniqueness_ignores_letter_case(): void
    {
        $user = User::factory()->create();
        $this->makeTeam($user);

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Beta', 'tag' => 'alp'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tag');
    }

    public function test_teams_with_the_same_slug_get_different_slugs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Team A', 'tag' => 'TA1'])
            ->assertCreated();

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Team-A', 'tag' => 'TA2'])
            ->assertCreated();

        $this->assertSame(
            ['team-a', 'team-a-2'],
            Team::orderBy('id')->pluck('slug')->all()
        );
    }

    public function test_captain_can_invite_user(): void
    {
        $captain = User::factory()->create();
        $other = User::factory()->create();
        $team = $this->makeTeam($captain);

        $this->actingAs($captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['user_id' => $other->id])
            ->assertCreated();

        $this->assertDatabaseHas('team_invitations', [
            'team_id' => $team->id,
            'user_id' => $other->id,
            'status' => 'pending',
        ]);
    }

    public function test_non_captain_cannot_invite(): void
    {
        $captain = User::factory()->create();
        $member = User::factory()->create();
        $other = User::factory()->create();
        $team = $this->makeTeam($captain);
        $team->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($member, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['user_id' => $other->id])
            ->assertForbidden();
    }

    public function test_captain_cannot_invite_self(): void
    {
        $captain = User::factory()->create();
        $team = $this->makeTeam($captain);

        $this->actingAs($captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['user_id' => $captain->id])
            ->assertStatus(422);
    }

    public function test_cannot_invite_existing_member(): void
    {
        $captain = User::factory()->create();
        $member = User::factory()->create();
        $team = $this->makeTeam($captain);
        $team->members()->attach($member->id, ['role' => 'member']);

        $this->actingAs($captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['user_id' => $member->id])
            ->assertStatus(422);
    }

    public function test_cannot_send_second_pending_invitation(): void
    {
        $captain = User::factory()->create();
        $other = User::factory()->create();
        $team = $this->makeTeam($captain);

        $this->actingAs($captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['user_id' => $other->id])
            ->assertCreated();

        $this->actingAs($captain, 'web')
            ->postJson("/api/teams/{$team->id}/invitations", ['user_id' => $other->id])
            ->assertStatus(422);

        $this->assertDatabaseCount('team_invitations', 1);
    }
}