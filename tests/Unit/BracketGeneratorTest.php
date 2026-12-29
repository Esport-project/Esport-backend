<?php

namespace Tests\Unit;

use App\Services\BracketGenerator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BracketGeneratorTest extends TestCase
{
    public static function teamCounts(): array
    {
        return [
            '4 teams' => [4],
            '6 teams' => [6],
            '8 teams' => [8],
            '16 teams' => [16],
        ];
    }

    public static function expectedShapes(): array
    {
        return [
            '4 teams' => [4, 2, 3, 0, 'semifinal'],
            '6 teams' => [6, 3, 7, 2, 'quarterfinal'],
            '8 teams' => [8, 3, 7, 0, 'quarterfinal'],
            '16 teams' => [16, 4, 15, 0, 'round_of_16'],
        ];
    }

    #[DataProvider('expectedShapes')]
    public function test_bracket_has_the_expected_shape(int $teams, int $rounds, int $matches, int $byes, string $firstStage): void
    {
        $bracket = (new BracketGenerator())->generate(range(1, $teams));

        $this->assertCount($matches, $bracket);
        $this->assertSame($rounds, max(array_column($bracket, 'round')));
        $this->assertSame($byes, count(array_filter($bracket, fn ($match) => $match['is_bye'])));
        $this->assertSame($firstStage, $bracket[0]['stage']);
        $this->assertSame('final', end($bracket)['stage']);
    }

    #[DataProvider('teamCounts')]
    public function test_every_team_plays_in_the_first_round_exactly_once(int $teams): void
    {
        $bracket = (new BracketGenerator())->generate(range(1, $teams));
        $firstRound = array_values(array_filter($bracket, fn ($match) => $match['round'] === 1));
        $ids = [];

        foreach ($firstRound as $match) {
            foreach ([$match['home_team_id'], $match['away_team_id']] as $id) {
                if ($id !== null) {
                    $ids[] = $id;
                }
            }
        }

        sort($ids);

        $this->assertSame(range(1, $teams), $ids);
    }

    #[DataProvider('teamCounts')]
    public function test_positions_are_unique_in_a_round_and_the_final_is_single(int $teams): void
    {
        $bracket = (new BracketGenerator())->generate(range(1, $teams));
        $keys = array_map(fn ($match) => $match['round'].'-'.$match['position'], $bracket);

        $this->assertSame(count($keys), count(array_unique($keys)));
        $this->assertCount(1, array_filter($bracket, fn ($match) => $match['stage'] === 'final'));
    }

    public function test_top_seeds_get_the_byes_and_move_on(): void
    {
        $bracket = (new BracketGenerator())->generate(range(1, 6));
        $byes = array_values(array_filter($bracket, fn ($match) => $match['is_bye']));

        $this->assertSame([1, 2], array_map(fn ($match) => $match['home_team_id'], $byes));

        foreach ($byes as $match) {
            $this->assertNull($match['away_team_id']);
            $this->assertSame($match['home_team_id'], $match['winner_team_id']);
        }

        $secondRound = array_values(array_filter($bracket, fn ($match) => $match['round'] === 2));

        $this->assertSame(1, $secondRound[0]['home_team_id']);
        $this->assertSame(2, $secondRound[1]['home_team_id']);
    }

    public function test_two_teams_play_only_the_final(): void
    {
        $bracket = (new BracketGenerator())->generate([10, 20]);

        $this->assertCount(1, $bracket);
        $this->assertSame('final', $bracket[0]['stage']);
    }

    public function test_one_team_is_not_enough(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BracketGenerator())->generate([1]);
    }
}