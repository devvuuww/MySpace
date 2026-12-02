<?php

namespace App\Mail;

use App\Models\BannerRequest;
use App\Models\RoomBooking;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RequestRejected extends Mailable
{
    use Queueable, SerializesModels;

    public bool $isRoomBooking;
    public string $referenceNo;
    public string $recipientName;
    public string $eventOrTitle;
    public string $roomOrLocation;
    public string $dateFormatted;
    public ?string $timeRange;
    public ?int $participants;
    public ?string $bannerSize;
    public string $actionUrl;

    public function __construct(
        public RoomBooking|BannerRequest $item,
        public string $reason
    ) {
        $this->isRoomBooking = $item instanceof RoomBooking;
        $this->referenceNo = (string) $item->reference_no;
        $this->recipientName = $item->user?->name ?? 'Requester';

        if ($item instanceof RoomBooking) {
            $this->eventOrTitle = (string) $item->event_name;
            $this->roomOrLocation = $item->room?->name ?? 'Room';
            $this->dateFormatted = $item->event_date instanceof Carbon
                ? $item->event_date->format('d M Y')
                : Carbon::parse((string) $item->event_date, 'Asia/Jakarta')->format('d M Y');
            $start = substr((string) $item->start_time, 0, 5);
            $end = substr((string) $item->end_time, 0, 5);
            $this->timeRange = "{$start} - {$end} WIB";
            $this->participants = (int) $item->participant_count;
            $this->bannerSize = null;
            $this->actionUrl = route('bookings.show', $item);
        } else {
            $this->eventOrTitle = (string) $item->title;
            $this->roomOrLocation = $item->bannerLocation?->name ?: ($item->placement_location ?: 'Campus Location');
            $startStr = $item->start_date instanceof Carbon
                ? $item->start_date->format('d M Y')
                : Carbon::parse((string) $item->start_date, 'Asia/Jakarta')->format('d M Y');
            $endStr = $item->end_date instanceof Carbon
                ? $item->end_date->format('d M Y')
                : Carbon::parse((string) $item->end_date, 'Asia/Jakarta')->format('d M Y');
            $this->dateFormatted = "{$startStr} – {$endStr}";
            $this->timeRange = null;
            $this->participants = null;
            $this->bannerSize = (string) ($item->getRawOriginal('banner_size') ?: $item->banner_size ?: 'Standard');
            $this->actionUrl = route('banners.show', $item);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject ?: "Your request {$this->referenceNo} is rejected",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.request-rejected',
        );
    }
}
