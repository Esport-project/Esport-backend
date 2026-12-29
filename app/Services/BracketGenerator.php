<?php

namespace App\Services;

use InvalidArgumentException;

class BracketGenerator
{
    public function generate(array $seededTeamIds): array
    {
        $teams = array_values($seededTeamIds);
        $count = count($teams);

        if ($count < 2) {
            throw new InvalidArgumentException('At least two teams are required.');
        }

        $size = 2;
        $roundCount = 1;

        while ($size < $count) {
            $size *= 2;
            $roundCount++;
        }

        $rounds = [];
        $matchesInRound = intdiv($size, 2);

        for ($round = 1; $round <= $roundCount; $round++) {
            for ($position = 1; $position <= $matchesInRound; $position++) {
                $rounds[$round][$position] = [
                    'round' => $round,
                    'stage' => $this->stage($matchesInRound * 2),
                    'position' => $position,
                    'home_team_id' => null,
                    'away_team_id' => null,
                    'winner_team_id' => null,
                    'is_bye' => false,
                ];
            }

            $matchesInRound = intdiv($matchesInRound, 2);
        }

        $order = $this->seedOrder($size);

        for ($position = 1; $position <= intdiv($size, 2); $position++) {
            $home = $teams[$order[($position - 1) * 2] - 1] ?? null;
            $away = $teams[$order[($position - 1) * 2 + 1] - 1] ?? null;

            $rounds[1][$position]['home_team_id'] = $home;
            $rounds[1][$position]['away_team_id'] = $away;

            if ($home !== null && $away === null) {
                $rounds[1][$position]['is_bye'] = true;
                $rounds[1][$position]['winner_team_id'] = $home;

                $slot = $position % 2 === 1 ? 'home_team_id' : 'away_team_id';
                $rounds[2][intdiv($position + 1, 2)][$slot] = $home;
            }
        }

        return array_merge(...array_map(
            fn (array $matches) => array_values($matches),
            array_values($rounds)
        ));
    }

    private function stage(int $teamsInRound): string
    {
        return match ($teamsInRound) {
            2 => 'final',
            4 => 'semifinal',
            8 => 'quarterfinal',
            default => 'round_of_'.$teamsInRound,
        };
    }

    private function seedOrder(int $size): array
    {
        $order = [1];

        while (count($order) < $size) {
            $total = count($order) * 2;
            $next = [];

            foreach ($order as $seed) {
                $next[] = $seed;
                $next[] = $total + 1 - $seed;
            }

            $order = $next;
        }

        return $order;
    }
}