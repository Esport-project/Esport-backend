<?php

namespace App\Services;

use InvalidArgumentException;

class RoundRobinScheduler
{
    public function generate(array $teamIds): array
    {
        $teams = array_values($teamIds);

        if (count($teams) < 2) {
            throw new InvalidArgumentException('At least two teams are required.');
        }

        if (count($teams) % 2 === 1) {
            $teams[] = null;
        }

        $count = count($teams);
        $rounds = [];

        for ($round = 0; $round < $count - 1; $round++) {
            $pairs = [];

            for ($i = 0; $i < $count / 2; $i++) {
                $home = $teams[$i];
                $away = $teams[$count - 1 - $i];

                if ($home === null || $away === null) {
                    continue;
                }

                if ($i === 0 && $round % 2 === 1) {
                    [$home, $away] = [$away, $home];
                }

                $pairs[] = [$home, $away];
            }

            $rounds[] = $pairs;

            $last = array_pop($teams);
            array_splice($teams, 1, 0, [$last]);
        }

        return $rounds;
    }
}