<?php

namespace App\Http\Controllers;

use App\Mail\PaymentReceivedMail;
use App\Models\Invoice;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function create(Request $request, Invoice $invoice): View|RedirectResponse
    {
        $invoice->loadMissing('appointment.patient', 'appointment.doctor.user');

        Gate::authorize('pay', $invoice);

        if ($invoice->status === 'paid') {
            return redirect()->route('patient.visits')->with('status', __('flash.invoice_already_paid'));
        }

        $split = Invoice::calculateSgkSplit((float) $invoice->amount, (bool) $invoice->appointment->patient->has_sgk);
        // Yalnizca gosterim icin bellekte hesaplanir; kalici yazma odeme aninda (store) yapilir.
        $invoice->fill([
            'sgk_covered_amount' => $split['covered'],
            'patient_payable_amount' => $split['payable'],
        ]);

        return view('payments.create', compact('invoice'));
    }

    public static function cardRules(): array
    {
        return [
            'card_number' => ['bail', 'required', 'digits:16', function ($attribute, $value, $fail) {
                if (! self::passesLuhn((string) $value)) {
                    $fail(__('payment.card_number_invalid'));
                }
            }],
            'card_holder' => ['required', 'string', 'max:255'],
            'expiry' => ['bail', 'required', 'regex:/^(0[1-9]|1[0-2])\/\d{2}$/', function ($attribute, $value, $fail) {
                [$month, $year] = explode('/', (string) $value);
                $end = Carbon::createFromDate(2000 + (int) $year, (int) $month, 1)->endOfMonth();
                if ($end->isPast()) {
                    $fail(__('payment.expiry_invalid'));
                }
            }],
            'cvv' => ['required', 'digits_between:3,4'],
        ];
    }

    public static function cardMessages(): array
    {
        return [
            'card_number.digits' => __('payment.card_number_invalid'),
            'expiry.regex' => __('payment.expiry_invalid'),
            'cvv.digits_between' => __('payment.cvv_invalid'),
        ];
    }

    private static function passesLuhn(string $number): bool
    {
        $sum = 0;
        $double = false;
        for ($i = strlen($number) - 1; $i >= 0; $i--) {
            $n = (int) $number[$i];
            if ($double) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $double = ! $double;
        }

        return $sum > 0 && $sum % 10 === 0;
    }

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $invoice->loadMissing('appointment.patient');

        Gate::authorize('pay', $invoice);

        if ($invoice->status === 'paid') {
            return redirect()->route('patient.visits')->with('status', __('flash.invoice_already_paid'));
        }

        $request->merge(['card_number' => preg_replace('/\D/', '', (string) $request->card_number)]);
        $request->validate(self::cardRules(), self::cardMessages());

        $cardDigits = preg_replace('/\D/', '', $request->card_number);
        $lastFour = substr($cardDigits, -4);

        $split = Invoice::calculateSgkSplit((float) $invoice->amount, (bool) $invoice->appointment->patient->has_sgk);

        // Atomik guncelleme: es zamanli iki istekten yalnizca biri "odendi"ye gecirebilir.
        $updated = Invoice::where('id', $invoice->id)
            ->where('status', '!=', 'paid')
            ->update([
                'status' => 'paid',
                'card_last_four' => $lastFour,
                'paid_at' => now(),
                'sgk_covered_amount' => $split['covered'],
                'patient_payable_amount' => $split['payable'],
            ]);

        if ($updated === 0) {
            return redirect()->route('patient.visits')->with('status', __('flash.invoice_already_paid'));
        }

        $invoice->refresh();

        Audit::record('updated', 'invoice', $invoice->id, ['status' => ['unpaid', 'paid']]);

        try {
            $invoice->loadMissing('appointment.patient.user', 'appointment.doctor.user');
            if ($email = $invoice->appointment->patient?->contactUser()?->email) {
                Mail::to($email)->send(new PaymentReceivedMail($invoice));
            }
        } catch (\Throwable $e) {
            Log::error('Odeme e-postasi gonderilemedi: ' . $e->getMessage());
        }

        return redirect()->route('patient.visits')->with('status', __('flash.payment_successful'));
    }
}
