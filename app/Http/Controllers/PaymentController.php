<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\BookingConfirmed;
use App\Services\PaymentService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    public function pay(Request $request, int $bookingId): JsonResponse
    {
        $booking = Booking::with('ticket')
            ->where('user_id', $request->user()->id)
            ->findOrFail($bookingId);

        if ($booking->status === 'cancelled') {
            return $this->error('Cannot process payment for a cancelled booking', 422);
        }

        if ($booking->payment && $booking->payment->status === 'success') {
            return $this->error('Booking is already paid', 422);
        }

        $payment = $this->paymentService->process($booking);

        if ($payment->status === 'success') {
            $booking->user->notify(new BookingConfirmed($booking->fresh(['ticket.event'])));
        }

        return $this->success(
            $payment->load('booking'),
            $payment->status === 'success' ? 'Payment successful' : 'Payment failed. Please try again.'
        );
    }

    public function show(int $id): JsonResponse
    {
        $payment = Payment::with('booking.ticket.event')->findOrFail($id);

        // Only booking owner or admin can view payment
        $user = request()->user();
        if (! $user->isAdmin() && $payment->booking->user_id !== $user->id) {
            return $this->error('Forbidden', 403);
        }

        return $this->success($payment);
    }
}
