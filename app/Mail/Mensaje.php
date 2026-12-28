<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Todos los correos de cuentas: unas líneas y, si hace falta, un botón o un código. */
class Mensaje extends Mailable
{
    /** @param list<string> $lineas */
    public function __construct(
        public string $asunto,
        public array $lineas,
        public ?string $boton = null,
        public ?string $url = null,
        public ?string $codigo = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'correo.mensaje', text: 'correo.mensaje-texto');
    }
}
