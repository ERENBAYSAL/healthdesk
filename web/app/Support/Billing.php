<?php

namespace App\Support;

use App\Mail\InvoiceCreatedMail;
use App\Models\Appointment;
use App\Models\Invoice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class Billing
{
    /**
     * Randevu tamamlaninca doktorun muayene ucretiyle fatura olusturur (SGK payi dahil) ve hastaya e-posta gonderir.
     * Faturasi zaten varsa ya da ucret 0 ise hicbir sey yapmaz. Hata olursa randevunun tamamlanmasi bozulmaz.
     */
    public static function createInvoiceFor(Appointment $appointment): ?Invoice
    {
        try {
            if ($appointment->invoice()->exists()) {
                return null;
            }

            $appointment->loadMissing('patient.user', 'doctor.user');
            $fee = round((float) ($appointment->doctor->consultation_fee ?? 0), 2);

            if ($fee <= 0) {
                return null;
            }

            $split = Invoice::calculateSgkSplit($fee, (bool) $appointment->patient?->has_sgk);

            try {
                $invoice = Invoice::create([
                    'appointment_id' => $appointment->id,
                    'amount' => $fee,
                    'sgk_covered_amount' => $split['covered'],
                    'patient_payable_amount' => $split['payable'],
                    'status' => 'unpaid',
                ]);
            } catch (UniqueConstraintViolationException) {
                // Ayni anda baska bir istek faturayi olusturdu.
                return null;
            }

            self::notify($invoice);

            return $invoice;
        } catch (\Throwable $e) {
            Log::error('Otomatik fatura olusturulamadi: ' . $e->getMessage());

            return null;
        }
    }

    private static function notify(Invoice $invoice): void
    {
        try {
            $invoice->loadMissing('appointment.patient.user', 'appointment.doctor.user');
            $email = $invoice->appointment?->patient?->contactUser()?->email;

            if ($email) {
                Mail::to($email)->send(new InvoiceCreatedMail($invoice));
            }
        } catch (\Throwable $e) {
            Log::error('Fatura e-postasi gonderilemedi: ' . $e->getMessage());
        }
    }
}
