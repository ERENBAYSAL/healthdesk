<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Prescription;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class PdfController extends Controller
{
    public function prescription(Request $request, Prescription $prescription): Response
    {
        Gate::authorize('view', $prescription);

        $prescription->load(['items', 'appointment.doctor.user', 'appointment.patient.user']);

        $pdf = Pdf::loadView('pdf.prescription', compact('prescription'));

        return $pdf->download('recete-' . $prescription->id . '.pdf');
    }

    public function invoice(Request $request, Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['appointment.doctor.user', 'appointment.patient.user']);

        $pdf = Pdf::loadView('pdf.invoice', compact('invoice'));

        return $pdf->download('fatura-' . $invoice->id . '.pdf');
    }
}
