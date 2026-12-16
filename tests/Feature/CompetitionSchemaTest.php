<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\CompetitionTeam;
use App\Models\Follow;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompetitionSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_competition_gets_default_status_and_rules(): void
    {
        $competition = Competition::factory()->create()->fresh();

        $this->assertSame(CompetitionStatus::Draft, $competition->status);
        $this->assertSame(3, $competition->rules['points']['win']);
    }

    public function test_team_cannot_register_twice_for_the_same_competition(): void
    {
        $competition = Competition::factory()->create();
        $team = Team::factory()->create();

        CompetitionTeam::create(['competition_id' => $competition->id, 'team_id' => $team->id]);

        $this->expectException(QueryException::class);

        CompetitionTeam::create(['competition_id' => $competition->id, 'team_id' => $team->id]);
    }

    public function test_user_cannot_follow_the_same_team_twice(): void
    {
        $user = User::factory()->create();
        $team = Team::factory()->create();

        $data = ['user_id' => $user->id, 'followable_type' => Team::class, 'followable_id' => $team->id];

        Follow::create($data);

        $this->expectException(QueryException::class);

        Follow::create($data);
    }
}