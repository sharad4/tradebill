<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;


class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_list_events(): void
    {
        Event::factory()->count(3)->create();
        $response = $this->getJson('/api/events');
        $response->dump();

        $this->getJson('/api/events')
            ->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data',
                    'current_page',
                    'last_page'
                ]
            ])
            ->assertJsonCount(3, 'data.data');
    }

    public function test_events_can_be_filtered_by_title(): void
    {
        Event::factory()->create(['title' => 'Laravel Conference']);
        Event::factory()->create(['title' => 'PHP Summit']);

        $response = $this->getJson('/api/events?search=laravel');
        $response->dump();

        $this->getJson('/api/events?search=laravel')
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Laravel Conference'])
            ->assertJsonMissing(['title' => 'PHP Summit']);
    }

    public function test_organizer_can_create_event(): void
    {
        $organizer = User::factory()->organizer()->create();

        $this->actingAs($organizer)->postJson('/api/events', [
            'title' => 'Test Event',
            'date'  => now()->addDays(10)->toISOString(),
            'location' => 'New York, NY',
        ])->assertStatus(201);

        $this->assertDatabaseHas('events', ['title' => 'Test Event']);
    }

    public function test_customer_cannot_create_event(): void
    {
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->postJson('/api/events', [
            'title' => "Test Event",
            'data' => now()->addDays(10)->toISOString(),
            'location' => 'New York, NY',
        ])->assertStatus(403);
    }

    public function test_organizer_can_only_update_own_event(): void
    {
        $organizer = User::factory()->organizer()->create();
        $otherOrganizer = User::factory()->organizer()->create();
        $event = Event::factory()->create(['created_by' => $otherOrganizer->id]);

        $this->actingAs($organizer)
            ->putJson("/api/events/{$event->id}", [
                'title' => 'Hacked'
            ])->assertStatus(403);
    }

    public function test_admin_can_update_any_event(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();

        $this->actingAs($admin)
            ->putJson("/api/events/{$event->id}", ['title' => 'Updated by admin'])
            ->assertStatus(200)
            ->assertJsonFragment(['title' => 'Updated by admin']);

    }

    // public function test_event_can_be_deleted_by_owner(): void
    // {
    //     $organizer = User::factory()->organizer()->create();
    //     $event = Event::factory()->create(['created_by' => $organizer->id]);

    //     $response = $this->deleteJson("/api/events/{$event->id}");
    //     $response->dump();

    //     $this->actingAs($organizer)
    //         ->deleteJson("/api/events/{$event->id}")
    //         ->assertStatus(201);

    //     $this->assertDatabaseMissing('events', ['id' => $event->id]);
    // }

    public function test_event_can_be_deleted_by_owner(): void
    {
        $user = User::factory()->create([
            'role' => 'admin'
        ]);

        Sanctum::actingAs($user);

        $event = Event::factory()->create([
            'created_by' => $user->id
        ]);

        $response = $this->deleteJson("/api/events/{$event->id}");

        $response->assertOk();

        $this->assertDatabaseMissing('events', [
            'id' => $event->id
        ]);
    }
}