<?php

namespace App\Mail;

use App\Models\Pendaftaran;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email akses LMS untuk pendaftar yang sudah terverifikasi menjadi siswa.
 * Dikirim manual oleh admin dari daftar pendaftar.
 */
class AksesLms extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Pendaftaran $pendaftaran, public string $pesan) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Akses LMS Bimbel Gambar Villa Merah');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.akses-lms',
            text: 'emails.akses-lms-teks',
            with: ['urlLms' => config('services.lms.url')],
        );
    }
}
