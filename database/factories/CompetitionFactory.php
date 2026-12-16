<?php

namespace Database\Factories;

use App\Enums\CompetitionFormat;
use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompetitionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'organizer_id' => User::factory(),
            'name' => fake()->words(3, true),
            'format' => CompetitionFormat::League,
            'min_teams' => 4,
            'max_teams' => 16,
            'registration_ends_at' => now()->addWeek(),
            'starts_at' => now()->addWeeks(2),
            'rules' => ['points' => ['win' => 3, 'draw' => 1, 'loss' => 0]],
        ];
    }
}