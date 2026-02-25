<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_book_a_ticket(): void
    {
        $customer = User::factory()->customer()->create();
        $ticket   = Ticket::factory()->create(['quantity' => 100]);

        $this->actingAs($customer)
            ->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 2])
            ->assertStatus(201)
            ->assertJsonFragment(['status' => 'pending']);

        $this->assertDatabaseHas('bookings', [
            'user_id'   => $customer->id,
            'ticket_id' => $ticket->id,
        ]);
    }

    public function test_cannot_book_more_than_available_quantity(): void
    {
        $customer = User::factory()->customer()->create();
        $ticket   = Ticket::factory()->create(['quantity' => 2]);

        $this->actingAs($customer)
            ->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 5])
            ->assertStatus(422);
    }

    public function test_double_booking_is_prevented(): void
    {
        $customer = User::factory()->customer()->create();
        $ticket   = Ticket::factory()->create(['quantity' => 100]);

        Booking::factory()->create([
            'user_id'   => $customer->id,
            'ticket_id' => $ticket->id,
            'status'    => 'confirmed',
        ]);

        $this->actingAs($customer)
            ->postJson("/api/tickets/{$ticket->id}/bookings", ['quantity' => 1])
            ->assertStatus(422);
    }

    public function test_customer_can_view_own_bookings(): void
    {
        $customer = User::factory()->customer()->create();
        Booking::factory()->count(3)->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->getJson('/api/bookings')
            ->assertStatus(200)
            ->assertJsonStructure(['success' ,'data' => ['data']]);
    }

    public function test_customer_can_cancel_booking(): void
    {
        $customer = User::factory()->customer()->create();
        $booking  = Booking::factory()->pending()->create(['user_id' => $customer->id]);

        $this->actingAs($customer)
            ->putJson("/api/bookings/{$booking->id}/cancel")
            ->assertStatus(200)
            ->assertJsonFragment(['status' => 'cancelled']);
    }

    public function test_cannot_cancel_already_cancelled_booking(): void
    {
        $customer = User::factory()->customer()->create();
        $booking  = Booking::factory()->create([
            'user_id' => $customer->id,
            'status'  => 'cancelled',
        ]);

        $this->actingAs($customer)
            ->putJson("/api/bookings/{$booking->id}/cancel")
            ->assertStatus(422);
    }
}