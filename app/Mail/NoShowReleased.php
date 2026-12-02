<?php

namespace App\Mail;

use App\Models\RoomBooking;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NoShowReleased extends Mailable
{
    use Queueable, SerializesModels;

    public string $recipientName;
    public string $roomName;
    public string $dateFormatted;
    public string $startTime;
    public string $endTime;
    public string $actionUrl;

    public function __construct(
        public RoomBooking $booking,
        public ?string $penaltyBlock = null
    ) {
        $this->recipientName = $booking->user?->name ?? 'Requester';
        $this->roomName = $booking->room?->name ?? 'Classroom';
        $this->dateFormatted = $booking->event_date instanceof Carbon
            ? $booking->event_date->format('d M Y')
            : Carbon::parse((string) $booking->event_date, 'Asia/Jakarta')->format('d M Y');
        $this->startTime = substr((string) $booking->start_time, 0, 5);
        $this->endTime = substr((string) $booking->end_time, 0, 5);
        $this->actionUrl = route('bookings.show', $booking);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject ?: "Your booking {$this->booking->reference_no} was released (no-show)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.no-show-released',
        );
    }
}
