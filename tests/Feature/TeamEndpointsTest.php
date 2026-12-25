<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionTeam;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamEndpointsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_create_or_view_teams(): void
    {
        $this->postJson('/api/teams', ['name' => 'Alpha', 'tag' => 'ALP'])->assertUnauthorized();
        $this->getJson('/api/teams/1')->assertUnauthorized();
    }

    public function test_user_can_create_team_and_becomes_captain(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', [
                'name' => 'Alpha',
                'tag' => 'alp',
                'logo' => 'https://example.com/logo.png',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Alpha')
            ->assertJsonPath('data.tag', 'ALP')
            ->assertJsonPath('data.captain_id', $user->id)
            ->assertJsonPath('data.roster.0.role', 'captain');

        $this->assertDatabaseHas('teams', ['short_name' => 'ALP', 'captain_id' => $user->id]);
        $this->assertDatabaseHas('team_members', ['user_id' => $user->id, 'role' => 'captain']);
    }

    public function test_logo_is_optional(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->postJson('/api/teams', ['name' => 'Alpha', 'tag' => 'ALP'])
            ->assertCreated()
            ->assertJsonPath('data.logo', null);
    }

    public function test_name_and_tag_must_be_unique(): void
    {
        Team::factory()->create(['name' => 'Alpha', 'short_name' => 'ALP']);
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Alpha', 'tag' => 'BET'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Beta', 'tag' => 'alp'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tag');
    }

    public function test_tag_must_have_two_to_five_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Alpha', 'tag' => 'A'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tag');

        $this->actingAs($user, 'web')
            ->postJson('/api/teams', ['name' => 'Alpha', 'tag' => 'ABCDEF'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tag');
    }

    public function test_show_returns_roster_and_competitions(): void
    {
        $team = Team::factory()->create();
        $team->members()->attach($team->captain_id, ['role' => 'captain']);

        $competition = Competition::factory()->create(['name' => 'Winter League']);
        CompetitionTeam::create([
            'competition_id' => $competition->id,
            'team_id' => $team->id,
            'status' => 'approved',
        ]);

        $this->actingAs(User::factory()->create(), 'web')
            ->getJson("/api/teams/{$team->id}")
            ->assertOk()
            ->assertJsonPath('data.roster.0.id', $team->captain_id)
            ->assertJsonPath('data.roster.0.role', 'captain')
            ->assertJsonPath('data.competitions.0.name', 'Winter League')
            ->assertJsonPath('data.competitions.0.registration_status', 'approved');
    }

    public function test_show_returns_404_for_unknown_team(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->getJson('/api/teams/999')
            ->assertNotFound();
    }
}