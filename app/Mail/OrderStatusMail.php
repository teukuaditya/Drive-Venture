<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Transaction $transaction, public string $statusMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Update Pesanan '.$this->transaction->order_id,
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.orders.status',
            with: [
                'transaction' => $this->transaction,
                'statusMessage' => $this->statusMessage,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
