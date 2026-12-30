<?php

namespace App\Mail;

use App\Models\TradeInRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Never repeats text the customer typed: anyone can enter someone else's address. */
class LaptopRequestPriced extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TradeInRequest $tradeInRequest) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your laptop trade-in offer - Request #'.$this->tradeInRequest->id);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.trade_in.laptop_priced');
    }
}
