<?php

namespace Database\Factories;

use App\Models\SocialEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SocialEvent> */
class SocialEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(SocialEvent::TYPES),
            'title' => fake()->randomElement(['Saturday social', 'Coffee loop', 'Hill reps', 'Sunday long one']),
            'description' => fake()->sentence(),
            'starts_at' => now()->addDays(3)->setTime(8, 0),
            'timezone' => 'Europe/London',
            'meeting_point' => 'Park gates',
            // Central London by default.
            'meeting_lat' => 51.5074,
            'meeting_lng' => -0.1278,
            'distance_km' => 10,
            'pace' => '6:00/km',
            'visibility' => 'public',
        ];
    }

    public function private(): static
    {
        return $this->state(['visibility' => 'private']);
    }

    public function at(float $lat, float $lng): static
    {
        return $this->state(['meeting_lat' => $lat, 'meeting_lng' => $lng]);
    }
}
