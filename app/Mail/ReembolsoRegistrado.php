<?php

namespace App\Mail;

use App\Models\ReservaPago;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReembolsoRegistrado extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly ReservaPago $pago) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Reembolso registrado - Qslab Sistemas');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reembolso-registrado');
    }
}
