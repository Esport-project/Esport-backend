<?php

namespace Database\Factories;

use App\Models\MatchReport;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\GameMatch; 
use App\Models\Team; 
use App\Models\User;

class MatchReportFactory extends Factory
{
    public function definition(): array
    {
        return [
        'match_id' => GameMatch::factory(),
        'reported_by_team_id' => Team::factory(),
        'reported_by_user_id' => User::factory(),
        'home_score' => 2,
        'away_score' => 1,
        ];
    }
}
