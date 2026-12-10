<?php

namespace Database\Seeders;

use App\Models\SocialEvent;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo data for local development: `php artisan migrate --seed`. */
    public function run(): void
    {
        $me = User::factory()->create([
            'name' => 'Demo Runner',
            'email' => 'demo@example.com',
            'home_location' => 'London',
            'home_lat' => 51.5074,
            'home_lng' => -0.1278,
        ]);

        $friend = User::factory()->create(['name' => 'Sam Cyclist']);
        $me->following()->attach($friend);

        SocialEvent::factory()->for($me, 'organiser')->create(['type' => 'run', 'title' => 'Thames social 10k']);
        SocialEvent::factory()->for($friend, 'organiser')->at(51.4613, -0.1156)->create(['type' => 'ride', 'title' => 'Box Hill coffee ride', 'distance_km' => 80, 'pace' => '25 km/h no-drop']);
        SocialEvent::factory()->for($friend, 'organiser')->private()->create(['title' => 'Friends-only tempo']);
        SocialEvent::factory()->at(53.4808, -2.2426)->create(['title' => 'Manchester canal run']);

        // Organisers are always going to their own events.
        SocialEvent::all()->each(fn (SocialEvent $e) => $e->attendees()->syncWithoutDetaching([$e->user_id]));
    }
}
