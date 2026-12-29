<?php

namespace Tests\Feature;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Exceptions\ScheduleGenerationException;
use App\Models\Competition;
use App\Models\CompetitionTeam;
use App\Models\Team;
use App\Services\CupBracketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CupBracketTest extends TestCase
{
    use RefreshDatabase;

    private function cupWithTeams(int $teams, array $attributes = []): Competition
    {
        $competition = Competition::factory()->create(array_merge([
            'format' => CompetitionFormat::Cup,
            'status' => CompetitionStatus::RegistrationOpen,
            'min_teams' => 2,
            'registration_ends_at' => now()->subHour(),
            'starts_at' => now()->addDay()->startOfHour(),
        ], $attributes));

        Team::factory()->count($teams)->create()->each(function (Team $team) use ($competition) {
            CompetitionTeam::create([
                'competition_id' => $competition->id,
                'team_id' => $team->id,
                'status' => 'approved',
            ]);
        });

        return $competition;
    }

    public function test_six_teams_get_a_bracket_with_two_byes(): void
    {
        $competition = $this->cupWithTeams(6);
        $startsAt = $competition->fresh()->starts_at;

        $created = app(CupBracketService::class)->generate($competition);

        $this->assertSame(7, $created);
        $this->assertSame(CompetitionStatus::InProgress, $competition->fresh()->status);

        $matches = $competition->matches()->get();

        $this->assertSame(4, $matches->where('stage', 'quarterfinal')->count());
        $this->assertSame(2, $matches->where('stage', 'semifinal')->count());
        $this->assertSame(1, $matches->where('stage', 'final')->count());

        $byes = $matches->filter(fn ($match) => $match->status === MatchStatus::Finished);

        $this->assertCount(2, $byes);
        $this->assertTrue($byes->every(
            fn ($match) => $match->away_team_id === null
                && $match->winner_team_id === $match->home_team_id
                && $match->finished_at !== null
        ));

        $this->assertSame(6, $matches->whereNotNull('next_match_id')->count());
        $this->assertNull($matches->firstWhere('stage', 'final')->next_match_id);
        $this->assertTrue($matches->firstWhere('stage', 'final')->scheduled_at->equalTo($startsAt->copy()->addDays(14)));
    }

    public function test_next_match_points_to_the_following_round(): void
    {
        $competition = $this->cupWithTeams(8);

        app(CupBracketService::class)->generate($competition);

        $matches = $competition->matches()->get()->keyBy('id');

        foreach ($matches as $match) {
            if ($match->next_match_id === null) {
                continue;
            }

            $next = $matches[$match->next_match_id];

            $this->assertSame($match->round_number + 1, $next->round_number);
            $this->assertSame(intdiv($match->position + 1, 2), $next->position);
        }
    }

    public function test_a_league_cannot_get_a_bracket(): void
    {
        $competition = $this->cupWithTeams(4, ['format' => CompetitionFormat::League]);

        $this->expectException(ScheduleGenerationException::class);

        app(CupBracketService::class)->generate($competition);
    }

    public function test_bracket_cannot_be_generated_twice(): void
    {
        $competition = $this->cupWithTeams(4);
        $service = app(CupBracketService::class);

        $service->generate($competition);

        $this->expectException(ScheduleGenerationException::class);

        $service->generate($competition->fresh());
    }

    public function test_too_few_teams_cannot_start_a_cup(): void
    {
        $competition = $this->cupWithTeams(3, ['min_teams' => 4]);

        $this->expectException(ScheduleGenerationException::class);

        try {
            app(CupBracketService::class)->generate($competition);
        } finally {
            $this->assertSame(0, $competition->matches()->count());
            $this->assertSame(CompetitionStatus::RegistrationOpen, $competition->fresh()->status);
        }
    }

    public function test_command_handles_cups_and_leagues_with_closed_registration(): void
    {
        $cup = $this->cupWithTeams(4);
        $league = $this->cupWithTeams(4, ['format' => CompetitionFormat::League]);

        $this->artisan('competitions:generate-schedule')->assertSuccessful();

        $this->assertSame(3, $cup->matches()->count());
        $this->assertSame(6, $league->matches()->count());
    }
}