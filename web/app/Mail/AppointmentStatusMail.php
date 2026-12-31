<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AppointmentStatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // Gecici bir SMTP hatasi e-postayi kaybettirmesin: kuyruk iscisi 3 kez dener.
    public $tries = 3;

    public function __construct(public Appointment $appointment, public string $status)
    {
        // Dil e-posta olusturulurken sabitlenir; kuyrukta islense bile istegin dilinde cizilir.
        $this->locale(app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.appointment_subject_' . $this->status),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.appointment-status',
            with: [
                'patientName' => $this->appointment->patient->user->name,
                'doctorName' => trim(str_replace('Dr.', '', $this->appointment->doctor->user->name)),
                'date' => $this->appointment->scheduled_at->format('d.m.Y'),
                'time' => $this->appointment->scheduled_at->format('H:i'),
                'statusLabel' => __('status.' . $this->status),
            ],
        );
    }
}
