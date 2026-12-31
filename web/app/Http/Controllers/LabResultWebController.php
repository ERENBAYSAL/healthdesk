<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveLabResultRequest;
use App\Models\Appointment;
use App\Models\LabResult;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LabResultWebController extends Controller
{
    public static function referenceRanges(): array
    {
        return [
            'Tam Kan Sayımı' => ['unit' => '', 'range' => 'WBC: 4.5-11.0 x10³/µL, HGB: 13.5-17.5 g/dL, PLT: 150-400 x10³/µL'],
            'Açlık Kan Şekeri' => ['unit' => 'mg/dL', 'range' => '70 - 100'],
            'Kolesterol (Total)' => ['unit' => 'mg/dL', 'range' => '< 200'],
            'HDL Kolesterol' => ['unit' => 'mg/dL', 'range' => '> 40'],
            'LDL Kolesterol' => ['unit' => 'mg/dL', 'range' => '< 130'],
            'TSH' => ['unit' => 'µIU/mL', 'range' => '0.4 - 4.0'],
            'Karaciğer Fonksiyon Testleri' => ['unit' => 'U/L', 'range' => 'ALT: 7-56, AST: 10-40'],
            'Böbrek Fonksiyon Testleri' => ['unit' => 'mg/dL', 'range' => 'Kreatinin: 0.6-1.3'],
            'İdrar Tahlili' => ['unit' => '', 'range' => 'Normal sınırlar içinde'],
            'Vitamin D' => ['unit' => 'ng/mL', 'range' => '30 - 100'],
            'Vitamin B12' => ['unit' => 'pg/mL', 'range' => '200 - 900'],
            'Demir' => ['unit' => 'µg/dL', 'range' => '60 - 170'],
            'EKG' => ['unit' => '', 'range' => 'Normal sinüs ritmi'],
            'Röntgen (Göğüs)' => ['unit' => '', 'range' => 'Patolojik bulgu yok'],
            'MR (Beyin)' => ['unit' => '', 'range' => 'Normal bulgular'],
        ];
    }

    public function create(Request $request, Appointment $appointment): View
    {
        $doctor = $request->user()->doctor;

        if (! $doctor || $appointment->doctor_id !== $doctor->id) {
            abort(403);
        }

        return view('lab-results.create', [
            'appointment' => $appointment->load('patient.user'),
            'testOptions' => array_keys(self::referenceRanges()),
        ]);
    }

    public function store(SaveLabResultRequest $request, Appointment $appointment): RedirectResponse
    {
        $doctor = $request->user()->doctor;

        if (! $doctor || $appointment->doctor_id !== $doctor->id) {
            abort(403);
        }

        $labResult = LabResult::create([
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $appointment->id,
            'test_name' => $request->test_name,
            'result' => $request->result,
            'tested_at' => $request->tested_at,
        ]);

        $labResult->load(['patient.user']);
        $reference = self::referenceRanges()[$request->test_name] ?? ['unit' => '', 'range' => 'Belirtilmemiş'];

        $pdf = Pdf::loadView('pdf.lab-result', [
            'labResult' => $labResult,
            'doctor' => $doctor->load('user'),
            'reference' => $reference,
            'interpretation' => $request->interpretation ?? 'normal',
        ]);

        $fileName = 'lab-reports/' . Str::uuid() . '.pdf';
        Storage::disk('local')->put($fileName, $pdf->output());

        $labResult->update([
            'file_path' => $fileName,
            'file_original_name' => 'rapor-' . Str::slug($request->test_name) . '.pdf',
        ]);

        return redirect()->route('dashboard')->with('status', __('flash.lab_result_created'));
    }
}
