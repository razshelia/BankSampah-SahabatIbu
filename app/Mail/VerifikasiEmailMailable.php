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
        public int $expireMinutes = 1440,
    ) {
        $this->durasi = self::labelDurasi($expireMinutes);
    }

    public string $durasi = '';

    public static function labelDurasi(int $menit): string
    {
        if ($menit >= 60 && $menit % 60 === 0) {
            return ($menit / 60).' jam';
        }

        return $menit.' menit';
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
