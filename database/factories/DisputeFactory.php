<?php

namespace Database\Factories;

use App\Models\Dispute;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\MatchReport; 
use App\Models\Team; 
use App\Models\User;

class DisputeFactory extends Factory
{
    public function definition(): array
    {
        return [
         'match_report_id' => MatchReport::factory(),
        'disputed_by_team_id' => Team::factory(),
        'disputed_by_user_id' => User::factory(),
        'comment' => fake()->sentence(12),
        ];
    }
}
