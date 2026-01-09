<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailySalesReportMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<int, array{name:string, sku?:string|null, qty:int, revenue:float}> $lines
     */
    public function __construct(
        public string $dateLabel,
        public array $lines,
        public int $totalQty,
        public float $totalRevenue
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Daily sales report ({$this->dateLabel})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-sales-report',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

