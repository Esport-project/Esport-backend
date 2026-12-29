<?php

namespace Tests\Feature;

use App\Enums\CompetitionFormat;
use App\Enums\CompetitionStatus;
use App\Enums\MatchStatus;
use App\Exceptions\ScheduleGenerationException;
use App\Models\Competition;
use App\Models\CompetitionTeam;
use App\Models\Team;
use App\Services\LeagueScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeagueScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function leagueWithTeams(int $teams, array $attributes = []): Competition
    {
        $competition = Competition::factory()->create(array_merge([
            'format' => CompetitionFormat::League,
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

    public function test_generation_creates_matches_with_dates_and_starts_the_league(): void
    {
        $competition = $this->leagueWithTeams(4);
        $startsAt = $competition->fresh()->starts_at;

        $created = app(LeagueScheduleService::class)->generate($competition);

        $this->assertSame(6, $created);
        $this->assertSame(CompetitionStatus::InProgress, $competition->fresh()->status);

        $matches = $competition->matches()->get();

        $this->assertCount(6, $matches);
        $this->assertSame(3, $matches->max('round_number'));
        $this->assertTrue($matches->every(
            fn ($match) => $match->status === MatchStatus::Scheduled && $match->stage === 'league'
        ));
        $this->assertTrue($matches->firstWhere('round_number', 1)->scheduled_at->equalTo($startsAt));
        $this->assertTrue($matches->firstWhere('round_number', 2)->scheduled_at->equalTo($startsAt->copy()->addDays(7)));
    }

    public function test_five_teams_produce_five_rounds_with_ten_matches(): void
    {
        $competition = $this->leagueWithTeams(5);

        app(LeagueScheduleService::class)->generate($competition);

        $this->assertSame(10, $competition->matches()->count());
        $this->assertSame(5, $competition->matches()->max('round_number'));
    }

    public function test_rejected_registrations_are_ignored(): void
    {
        $competition = $this->leagueWithTeams(3);

        CompetitionTeam::create([
            'competition_id' => $competition->id,
            'team_id' => Team::factory()->create()->id,
            'status' => 'rejected',
        ]);

        app(LeagueScheduleService::class)->generate($competition);

        $this->assertSame(3, $competition->matches()->count());
    }

    public function test_too_few_teams_cannot_start_a_league(): void
    {
        $competition = $this->leagueWithTeams(3, ['min_teams' => 4]);

        $this->expectException(ScheduleGenerationException::class);

        try {
            app(LeagueScheduleService::class)->generate($competition);
        } finally {
            $this->assertSame(0, $competition->matches()->count());
            $this->assertSame(CompetitionStatus::RegistrationOpen, $competition->fresh()->status);
        }
    }

    public function test_a_cup_cannot_get_a_league_schedule(): void
    {
        $competition = $this->leagueWithTeams(4, ['format' => CompetitionFormat::Cup]);

        $this->expectException(ScheduleGenerationException::class);

        app(LeagueScheduleService::class)->generate($competition);
    }

    public function test_schedule_cannot_be_generated_twice(): void
    {
        $competition = $this->leagueWithTeams(4);
        $service = app(LeagueScheduleService::class);

        $service->generate($competition);

        $this->expectException(ScheduleGenerationException::class);

        $service->generate($competition->fresh());
    }

    public function test_command_without_argument_processes_only_closed_registrations(): void
    {
        $due = $this->leagueWithTeams(4);
        $notYet = $this->leagueWithTeams(4, ['registration_ends_at' => now()->addDay()]);

        $this->artisan('competitions:generate-schedule')->assertSuccessful();

        $this->assertSame(CompetitionStatus::InProgress, $due->fresh()->status);
        $this->assertSame(CompetitionStatus::RegistrationOpen, $notYet->fresh()->status);
    }

    public function test_command_with_an_id_ignores_the_registration_date(): void
    {
        $competition = $this->leagueWithTeams(4, ['registration_ends_at' => now()->addDay()]);

        $this->artisan('competitions:generate-schedule', ['competition' => $competition->id])->assertSuccessful();

        $this->assertSame(6, $competition->matches()->count());
    }

    public function test_command_fails_for_an_unknown_competition(): void
    {
        $this->artisan('competitions:generate-schedule', ['competition' => 999])->assertFailed();
    }
}