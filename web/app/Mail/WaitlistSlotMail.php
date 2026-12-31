<?php

namespace App\Mail;

use App\Models\WaitlistEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WaitlistSlotMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // Gecici bir SMTP hatasi e-postayi kaybettirmesin: kuyruk iscisi 3 kez dener.
    public $tries = 3;

    public function __construct(public WaitlistEntry $entry)
    {
        // Dil e-posta olusturulurken sabitlenir; kuyrukta islense bile istegin dilinde cizilir.
        $this->locale(app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.waitlist_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.waitlist-slot',
            with: [
                'patientName' => $this->entry->patient->user->name,
                'doctorName' => trim(str_replace('Dr.', '', $this->entry->doctor->user->name)),
                'date' => $this->entry->freed_slot_at->format('d.m.Y'),
                'time' => $this->entry->freed_slot_at->format('H:i'),
            ],
        );
    }
}
