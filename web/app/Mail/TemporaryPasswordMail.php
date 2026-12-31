<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Bilerek ShouldQueue DEGIL: duz sifre icerir ve kuyruk tablosuna yazilmamalidir.
class TemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $password, public int $minutes)
    {
        $this->locale(app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.temp_password_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.temporary-password');
    }
}
