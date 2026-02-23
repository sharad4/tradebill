<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Ticket;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PaymentService();
    }

    public function test_process_creates_a_payment_record(): void
    {
        $ticket  = Ticket::factory()->create(['price' => 100.00]);
        $booking = Booking::factory()->pending()->create([
            'ticket_id' => $ticket->id,
            'quantity'  => 2,
        ]);

        $payment = $this->service->process($booking);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals($booking->id, $payment->booking_id);
        $this->assertContains($payment->status, ['success', 'failed']);
        $this->assertNotNull($payment->transaction_ref);
    }

    public function test_process_calculates_correct_amount(): void
    {
        $ticket  = Ticket::factory()->create(['price' => 75.00]);
        $booking = Booking::factory()->pending()->create([
            'ticket_id' => $ticket->id,
            'quantity'  => 3,
        ]);

        $payment = $this->service->process($booking);

        $this->assertEquals(225.00, $payment->amount);
    }

    public function test_successful_payment_confirms_booking(): void
    {
        config(['payment.success_rate' => 100]); // Force success

        $ticket  = Ticket::factory()->create(['price' => 50.00]);
        $booking = Booking::factory()->pending()->create(['ticket_id' => $ticket->id]);

        $payment = $this->service->process($booking);

        $this->assertEquals('success', $payment->status);
        $this->assertEquals('confirmed', $booking->fresh()->status);
    }

    public function test_failed_payment_does_not_confirm_booking(): void
    {
        config(['payment.success_rate' => 0]); // Force failure

        $ticket  = Ticket::factory()->create(['price' => 50.00]);
        $booking = Booking::factory()->pending()->create(['ticket_id' => $ticket->id]);

        $payment = $this->service->process($booking);

        $this->assertEquals('failed', $payment->status);
        $this->assertEquals('pending', $booking->fresh()->status);
    }

    public function test_refund_updates_payment_and_booking_status(): void
    {
        $ticket  = Ticket::factory()->create();
        $booking = Booking::factory()->confirmed()->create(['ticket_id' => $ticket->id]);
        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'status'     => 'success',
        ]);

        $refunded = $this->service->refund($payment);

        $this->assertEquals('refunded', $refunded->status);
        $this->assertEquals('cancelled', $booking->fresh()->status);
    }
}
