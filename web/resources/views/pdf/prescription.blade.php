@php($appointment = $prescription->appointment)
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Reçete</title>
    <style>
        @include('pdf.partials.document-style')
        .notes { margin-top: 18px; padding: 15px 20px; background: #f1f6ff; line-height: 1.5; }
        .sign { margin-top: 26px; }
    </style>
</head>
<body>
    @include('pdf.partials.head', ['kind' => 'Reçete', 'number' => 'RX-' . str_pad($prescription->id, 6, '0', STR_PAD_LEFT), 'dateLabel' => 'Düzenlenme tarihi', 'date' => $prescription->created_at->format('d.m.Y')])
    <div class="page">
        <table class="people"><tr>
            <td><span class="muted">Hasta</span><b>{{ \App\Support\PdfTheme::text($appointment->patient->user->name) }}</b></td>
            <td><span class="muted">Düzenleyen doktor</span><b>{{ \App\Support\PdfTheme::text($appointment->doctor->user->name) }}</b><span class="muted">{{ __('specialties.' . $appointment->doctor->specialty) }}</span></td>
        </tr></table>

        <h2>Reçete edilen ilaçlar</h2>
        <table class="rows">
            <tr><th style="width: 45%">İlaç</th><th>Kullanım</th></tr>
            @foreach($prescription->items as $item)
                <tr><td><strong>{{ \App\Support\PdfTheme::text($item->medicine_name) }}</strong></td><td>{{ \App\Support\PdfTheme::text($item->dosage) }}</td></tr>
            @endforeach
        </table>

        @if($prescription->notes)
            <div class="notes"><span class="muted">Doktorun notu</span><br>{{ \App\Support\PdfTheme::text($prescription->notes) }}</div>
        @endif

        <div class="sign"><span class="pill blue">Dijital olarak onaylanmıştır</span></div>
    </div>
</body>
</html>
