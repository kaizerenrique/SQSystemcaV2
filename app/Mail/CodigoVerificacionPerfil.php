<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CodigoVerificacionPerfil extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $codigo) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Código de verificación de perfil');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.codigo-verificacion-perfil');
    }
}
