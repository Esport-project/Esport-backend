<?php

namespace Tests\Unit;

use App\Services\RoundRobinScheduler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RoundRobinSchedulerTest extends TestCase
{
    public static function teamCounts(): array
{
    return [
        '4 teams' => [4],
        '5 teams' => [5],
        '16 teams' => [16],
    ];
}

public static function expectedSizes(): array
{
    return [
        '4 teams' => [4, 3, 6],
        '5 teams' => [5, 5, 10],
        '16 teams' => [16, 15, 120],
    ];
}

    #[DataProvider('expectedSizes')]
    public function test_schedule_has_the_correct_number_of_rounds_and_matches(int $teams, int $rounds, int $matches): void
    {
        $schedule = (new RoundRobinScheduler())->generate(range(1, $teams));

        $this->assertCount($rounds, $schedule);
        $this->assertSame($matches, array_sum(array_map('count', $schedule)));
    }

    #[DataProvider('teamCounts')]
    public function test_no_team_plays_twice_in_one_round(int $teams): void
    {
        $schedule = (new RoundRobinScheduler())->generate(range(1, $teams));

        foreach ($schedule as $round) {
            $playing = array_merge(...$round);

            $this->assertSame(count($playing), count(array_unique($playing)));
        }
    }

    #[DataProvider('teamCounts')]
    public function test_every_team_meets_every_other_team_exactly_once(int $teams): void
    {
        $schedule = (new RoundRobinScheduler())->generate(range(1, $teams));
        $pairs = [];

        foreach ($schedule as $round) {
            foreach ($round as [$home, $away]) {
                $pairs[] = min($home, $away).'-'.max($home, $away);
            }
        }

        $this->assertCount($teams * ($teams - 1) / 2, $pairs);
        $this->assertSame(count($pairs), count(array_unique($pairs)));
    }

    public function test_with_an_odd_number_of_teams_each_team_has_one_bye(): void
    {
        $schedule = (new RoundRobinScheduler())->generate(range(1, 5));
        $appearances = [];

        foreach ($schedule as $round) {
            foreach ($round as $pair) {
                foreach ($pair as $team) {
                    $appearances[$team] = ($appearances[$team] ?? 0) + 1;
                }
            }
        }

        $this->assertSame([4, 4, 4, 4, 4], array_values($appearances));
    }
}