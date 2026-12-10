<?php

namespace Tests\Feature;

use App\Models\SocialEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_shows_nearby_public_events_only(): void
    {
        SocialEvent::factory()->at(51.51, -0.13)->create(['title' => 'London run']);
        SocialEvent::factory()->at(53.48, -2.24)->create(['title' => 'Manchester run']);
        SocialEvent::factory()->at(51.50, -0.12)->private()->create(['title' => 'Hidden run']);
        SocialEvent::factory()->at(51.50, -0.12)->create(['title' => 'Old run', 'starts_at' => now()->subDays(2)]);

        $user = User::factory()->create(['home_lat' => 51.5, 'home_lng' => -0.12, 'feed_radius_km' => 50]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('London run')
            ->assertDontSee('Manchester run')
            ->assertDontSee('Hidden run')
            ->assertDontSee('Old run');
    }

    public function test_guest_can_use_browser_location(): void
    {
        SocialEvent::factory()->at(51.51, -0.13)->create(['title' => 'London run']);
        SocialEvent::factory()->at(53.48, -2.24)->create(['title' => 'Manchester run']);

        $this->get('/?lat=53.48&lng=-2.24&radius=25')->assertOk()->assertSee('Manchester run')->assertDontSee('London run');
        $this->get('/')->assertOk()->assertSee('Manchester run')->assertSee('London run');
    }

    public function test_follow_is_one_way_and_feeds_following_section(): void
    {
        [$me, $friend] = User::factory()->count(2)->create();
        SocialEvent::factory()->for($friend, 'organiser')->at(-33.86, 151.2)->create(['title' => 'Sydney ride']);

        $this->actingAs($me)->post(route('people.follow', $friend))->assertSessionHas('status');

        $this->assertTrue($me->isFollowing($friend));
        $this->assertFalse($friend->isFollowing($me));
        $this->actingAs($me)->get('/')->assertSee('From people you follow')->assertSee('Sydney ride');

        $this->actingAs($me)->delete(route('people.unfollow', $friend));
        $this->assertFalse($me->fresh()->isFollowing($friend));
    }

    public function test_settings_save_home_area(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings', [
            'name' => 'New Name', 'home_location' => 'Leeds', 'home_lat' => 53.8, 'home_lng' => -1.55, 'feed_radius_km' => 25,
        ])->assertRedirect(route('feed'));

        $user->refresh();
        $this->assertSame('Leeds', $user->home_location);
        $this->assertSame(25, $user->feed_radius_km);
    }
}
