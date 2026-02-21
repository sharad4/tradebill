<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(private readonly Booking $booking)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->booking->ticket;
        $event = $ticket->event;
        return (new MailMessage)
            ->subject('Booking Confirmed - ' . $event->title)
            ->greeting('Hello ' . $notifiable->name . '!')
            ->line('Your booking has been confirmed.')
            ->line('**Event:** ' . $event->title)
            ->line('**Date:** ' . $event->date->format('D, d M Y H:i'))
            ->line('**Location:** ' . $event->location)
            ->line('**Ticket Type: ' . $ticket->type)
            ->line('**Quantity:** ' . $this->booking->quantity)
            ->line('**Total Paid:** $' . number_format($ticket->price * $this->booking->quantity, 2))
            ->line('Booking Reference: #' . $this->booking->id)
            ->action('View Booking', url('/api/bookings/' . $this->booking->id))
            ->line('Thank you for using our booking!!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $event = $this->booking->ticket->event;

        return [
            'booking_id' => $this->booking->id,
            'event_id' => $event->id,
            'event_name' => $event->title,
            'message'   => "Your booking for {$event->title} has been confirmet"
        ];
    }
}
