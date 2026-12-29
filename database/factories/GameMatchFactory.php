<?php

namespace Database\Factories;

use App\Models\GameMatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Competition;
use App\Models\Team;

class GameMatchFactory extends Factory
{
    public function definition(): array
{
    return [
        'competition_id' => Competition::factory(),
        'round_number' => 1,
        'stage' => 'league',
        'position' => fake()->unique()->numberBetween(1, 30000),
        'home_team_id' => Team::factory(),
        'away_team_id' => Team::factory(),
    ];
}
}
