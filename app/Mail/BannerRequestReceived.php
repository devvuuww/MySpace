<?php

namespace App\Mail;

use App\Models\BannerRequest;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BannerRequestReceived extends Mailable
{
    use Queueable, SerializesModels;

    public string $recipientName;
    public string $locationName;
    public string $datesFormatted;
    public string $bannerSize;
    public string $actionUrl;

    public function __construct(public BannerRequest $banner)
    {
        $this->recipientName = $banner->user?->name ?? 'Requester';
        $this->locationName = $banner->bannerLocation?->name ?: ($banner->placement_location ?: 'Campus Location');
        $startStr = $banner->start_date instanceof Carbon
            ? $banner->start_date->format('d M Y')
            : Carbon::parse((string) $banner->start_date, 'Asia/Jakarta')->format('d M Y');
        $endStr = $banner->end_date instanceof Carbon
            ? $banner->end_date->format('d M Y')
            : Carbon::parse((string) $banner->end_date, 'Asia/Jakarta')->format('d M Y');
        $this->datesFormatted = "{$startStr} – {$endStr}";
        $this->bannerSize = (string) ($banner->getRawOriginal('banner_size') ?: $banner->banner_size ?: 'Standard');
        $this->actionUrl = route('banners.show', $banner);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject ?: "Your banner request {$this->banner->reference_no} is received",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.banner-request-received',
        );
    }
}
