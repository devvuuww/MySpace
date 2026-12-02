<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyRecap extends Mailable
{
    use Queueable, SerializesModels;

    public string $recipientName;
    public int $totalCount;
    public string $actionUrl;

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function __construct(
        public string $dateFormatted,
        public array $items = [],
        ?string $recipientName = null,
        ?int $totalCount = null
    ) {
        $this->recipientName = $recipientName ?: 'General Affairs Staff';
        $this->totalCount = $totalCount ?? count($items);
        $this->actionUrl = route('ga.dashboard');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject ?: "Pending requests for {$this->dateFormatted}: {$this->totalCount} request(s)",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-recap',
        );
    }
}
