<?php

namespace App\Services;

use app\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Str;

class PaymentService
{
    public function process(Booking $booking): Payment
    {
        $simulatedSuccess = $this->simulatePayment();

        $payment = Payment::create([
            'booking_id'    => $booking->id,
            'amount'        => $booking->ticket->price * $booking->quantity,
            'status'    => $simulatedSuccess ? 'success' : 'failed',
            'trnasaction_ref' => 'TXN-' . strtoupper(Str::random(12)),
        ]);

        if ($simulatedSuccess) {
            $booking->update(['status' => 'confirmed']);
        }

        return $payment;
    }

    /**
     * Process a refund for a payment
     */
    public function refund(Payment $payment): Payment
    {
        $payment->update(['status' => 'refunded']);

        $payment->booking->update(['status' => 'cancelled']);

        return $payment->fresh();
    }

    public function simulatePayment(): bool
    {
        $sucessRate = config('payment.success_rate', 90);
        return rand(1, 100) <= $sucessRate;
    }
}