<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifikasiEmailMailable extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $verificationUrl,
        public int $expireMinutes = 60,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Konfirmasi Alamat Email · Bank Sampah Sahabat Ibu',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verifikasi-email',
            text: 'emails.verifikasi-email-text',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
