<?php

namespace Tests\Feature;

use App\Models\SocialEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'run',
            'title' => 'Saturday 10k',
            'starts_at' => now()->addWeek()->format('Y-m-d').'T08:30',
            'timezone' => 'Europe/London',
            'meeting_point' => 'Park gates',
            'meeting_lat' => 51.5,
            'meeting_lng' => -0.12,
            'pace' => '6:00/km',
            'visibility' => 'public',
        ], $overrides);
    }

    public function test_guests_cannot_create_events(): void
    {
        $this->get('/events/new')->assertRedirect(route('login'));
        $this->post('/events', $this->payload())->assertRedirect(route('login'));
    }

    public function test_create_event_with_gpx(): void
    {
        Storage::fake();
        $user = User::factory()->create();
        $gpx = UploadedFile::fake()->createWithContent('loop.gpx', file_get_contents(base_path('tests/fixtures/loop.gpx')));

        $response = $this->actingAs($user)->post('/events', $this->payload(['gpx' => $gpx]));

        $event = SocialEvent::firstOrFail();
        $response->assertRedirect(route('events.show', $event));
        $this->assertCount(4, $event->route);
        $this->assertEqualsWithDelta(3.0, $event->distance_km, 0.05);
        Storage::assertExists($event->gpx_path);
        // 08:30 London time in winter/summer is stored as UTC.
        $this->assertSame('08:30', $event->localStart()->format('H:i'));
        $this->assertTrue($event->attendees->contains($user), 'organiser is going');

        $this->get(route('events.show', $event))->assertOk()->assertSee('Saturday 10k')->assertSee('Download GPX');
        $this->get(route('events.gpx', $event))->assertOk();
        $this->get(route('events.ics', $event))->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
    }

    public function test_bad_gpx_is_rejected(): void
    {
        Storage::fake();
        $user = User::factory()->create();
        $gpx = UploadedFile::fake()->createWithContent('bad.gpx', '<gpx></gpx>');

        $this->actingAs($user)->post('/events', $this->payload(['gpx' => $gpx]))->assertSessionHasErrors('gpx');
        $this->assertDatabaseCount('social_events', 0);
    }

    public function test_only_organiser_can_edit(): void
    {
        $event = SocialEvent::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('events.edit', $event))->assertForbidden();
        $this->actingAs($other)->put(route('events.update', $event), $this->payload())->assertForbidden();
        $this->actingAs($other)->delete(route('events.destroy', $event))->assertForbidden();

        $this->actingAs($event->organiser)->put(route('events.update', $event), $this->payload(['title' => 'Renamed']))
            ->assertRedirect(route('events.show', $event));
        $this->assertSame('Renamed', $event->fresh()->title);
    }

    public function test_private_event_is_reachable_by_link_but_not_listed(): void
    {
        $event = SocialEvent::factory()->private()->create(['title' => 'Secret tempo']);

        $this->get(route('events.show', $event))->assertOk()->assertSee('Secret tempo')->assertSee('noindex', false);
        $this->get('/')->assertDontSee('Secret tempo');
        $this->get(route('people.show', $event->organiser))->assertDontSee('Secret tempo');
    }

    public function test_rsvp_respects_limit(): void
    {
        $event = SocialEvent::factory()->create(['max_attendees' => 2]);
        $event->attendees()->attach($event->user_id);
        [$a, $b] = User::factory()->count(2)->create();

        $this->actingAs($a)->post(route('events.rsvp', $event))->assertSessionHas('status');
        $this->actingAs($b)->post(route('events.rsvp', $event))->assertSessionHasErrors('rsvp');
        $this->assertSame(2, $event->attendees()->count());

        $this->actingAs($a)->delete(route('events.unrsvp', $event));
        $this->actingAs($b)->post(route('events.rsvp', $event))->assertSessionHas('status');
        $this->assertTrue($event->attendees()->whereKey($b->id)->exists());
    }
}
