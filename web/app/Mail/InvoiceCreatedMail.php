<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    // Gecici bir SMTP hatasi e-postayi kaybettirmesin: kuyruk iscisi 3 kez dener.
    public $tries = 3;

    public function __construct(public Invoice $invoice)
    {
        // Dil e-posta olusturulurken sabitlenir; kuyrukta islense bile istegin dilinde cizilir.
        $this->locale(app()->getLocale());
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('mail.invoice_created_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.invoice-created',
            with: [
                'patientName' => $this->invoice->appointment->patient->user->name,
                'doctorName' => trim(str_replace('Dr.', '', $this->invoice->appointment->doctor->user->name)),
                'amount' => number_format($this->invoice->amount, 2),
                'payableAmount' => number_format($this->invoice->patient_payable_amount, 2),
            ],
        );
    }
}
