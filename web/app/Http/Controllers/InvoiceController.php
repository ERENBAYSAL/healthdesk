<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function myInvoices(Request $request)
    {
        $patient = $request->user()->patient ?? abort(404);

        $invoices = Invoice::with('appointment.doctor.user:id,name')
            ->whereHas('appointment', function ($query) use ($patient) {
                $query->where('patient_id', $patient->id);
            })
            ->orderByDesc('created_at')
            ->get();

        $invoices->each(function (Invoice $invoice) {
            $invoice->setAttribute('can_pay', $invoice->status !== 'paid');
            $invoice->setAttribute('pdf_url', url('/api/invoices/' . $invoice->id . '/pdf'));
        });

        return response()->json($invoices);
    }

    public function markPaid(Request $request, Invoice $invoice)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => __('api.forbidden')], 403);
        }

        if ($invoice->status === 'paid') {
            return response()->json(['message' => __('api.invoice_already_paid')], 409);
        }

        $invoice->markAsPaid();

        return response()->json($invoice);
    }
}
