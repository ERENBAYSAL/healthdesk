<?php

namespace App\Http\Controllers;

use App\Mail\PaymentReceivedMail;
use App\Models\Invoice;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class InvoicePaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice): JsonResponse
    {
        $invoice->loadMissing('appointment.patient');

        if (! Gate::forUser($request->user())->allows('pay', $invoice)) {
            return response()->json(['message' => __('api.forbidden')], 403);
        }

        if ($invoice->status === 'paid') {
            return response()->json(['message' => __('flash.invoice_already_paid')], 409);
        }

        $request->merge(['card_number' => preg_replace('/\D/', '', (string) $request->card_number)]);
        $validator = Validator::make($request->all(), PaymentController::cardRules(), PaymentController::cardMessages());

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $lastFour = substr((string) $request->card_number, -4);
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
            return response()->json(['message' => __('flash.invoice_already_paid')], 409);
        }

        $invoice->refresh();

        Audit::record('updated', 'invoice', $invoice->id, ['status' => ['unpaid', 'paid']]);

        try {
            $invoice->loadMissing('appointment.patient.user', 'appointment.doctor.user');
            $email = $invoice->appointment->patient?->user?->email;

            if ($email) {
                Mail::to($email)->send(new PaymentReceivedMail($invoice));
            }
        } catch (\Throwable $e) {
            Log::error('Odeme e-postasi gonderilemedi: ' . $e->getMessage());
        }

        return response()->json([
            'id' => $invoice->id,
            'status' => $invoice->status,
            'amount' => (float) $invoice->amount,
            'sgk_covered_amount' => (float) $invoice->sgk_covered_amount,
            'patient_payable_amount' => (float) $invoice->patient_payable_amount,
            'card_last_four' => $invoice->card_last_four,
            'paid_at' => $invoice->paid_at?->toIso8601String(),
        ]);
    }
}
