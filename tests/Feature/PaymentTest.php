<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;


class PaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_process_payment(): void
    {
        Notification::fake();

        $customer = User::factory()->customer()->create();
        $ticket = Ticket::factory()->create(['price' => 50.00]);
        $booking = Booking::factory()->pending()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
        ]);

        // Force success
        $this->mock(PaymentService::class, function ($mock) use ($booking) {
            $payment = Payment::make([
                'booking_id'      => $booking->id,
                'amount'          => 100.00,
                'status'          => 'success',
                'transaction_ref' => 'TXN-TEST',
            ]);
            $payment->id = 1;
            $mock->shouldReceive('process')->once()->andReturn($payment);
        });

        $this->actingAs($customer)
            ->postJson("/api/bookings/{$booking->id}/payment")
            ->assertStatus(200)
            ->assertJsonFragment(['status' => 'success']);
    }

    public function test_cannot_pay_for_cancelled_booking(): void
    {
        $customer = User::factory()->customer()->create();
        $booking  = Booking::factory()->create([
            'user_id' => $customer->id,
            'status'  => 'cancelled',
        ]);

        $this->actingAs($customer)
            ->postJson("/api/bookings/{$booking->id}/payment")
            ->assertStatus(422);
    }

    public function test_payment_details_accessible_by_owner(): void
    {
        $customer = User::factory()->customer()->create();
        $booking  = Booking::factory()->confirmed()->create(['user_id' => $customer->id]);
        $payment  = Payment::factory()->create(['booking_id' => $booking->id]);

        $this->actingAs($customer)
            ->getJson("/api/payments/{$payment->id}")
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $payment->id]);
    }

    public function test_other_user_cannot_view_payment(): void
    {
        $owner   = User::factory()->customer()->create();
        $other   = User::factory()->customer()->create();
        $booking = Booking::factory()->confirmed()->create(['user_id' => $owner->id]);
        $payment = Payment::factory()->create(['booking_id' => $booking->id]);

        $this->actingAs($other)
            ->getJson("/api/payments/{$payment->id}")
            ->assertStatus(403);
    }
}
