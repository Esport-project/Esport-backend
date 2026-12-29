<?php

namespace Database\Factories;

use App\Models\DisputeAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Dispute;

class DisputeAttachmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'dispute_id' => Dispute::factory(),
            'path' => 'disputes/'.fake()->uuid().'.png',
        ];
    }
}
