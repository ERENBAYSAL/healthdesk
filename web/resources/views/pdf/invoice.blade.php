@php($appointment = $invoice->appointment)
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Fatura</title>
    <style>
        @include('pdf.partials.document-style')
        .rows .num { text-align: right; }
        .total { margin-top: 18px; }
        .total td { padding: 18px 20px; background: #f1f6ff; vertical-align: middle; }
        .total .sum { text-align: right; font-size: 29px; font-weight: bold; letter-spacing: -1px; }
    </style>
</head>
<body>
    @include('pdf.partials.head', ['kind' => 'Fatura', 'number' => 'INV-' . str_pad($invoice->id, 6, '0', STR_PAD_LEFT), 'dateLabel' => 'Fatura tarihi', 'date' => $invoice->created_at->format('d.m.Y')])
    <div class="page">
        <table class="people"><tr>
            <td><span class="muted">Hasta</span><b>{{ \App\Support\PdfTheme::text($appointment->patient->user->name) }}</b></td>
            <td><span class="muted">Hizmet veren doktor</span><b>{{ \App\Support\PdfTheme::text($appointment->doctor->user->name) }}</b><span class="muted">{{ __('specialties.' . $appointment->doctor->specialty) }}</span></td>
        </tr></table>

        <h2>Hizmet dökümü</h2>
        <table class="rows">
            <tr><th>Açıklama</th><th class="num">Tutar</th></tr>
            <tr><td>Muayene, {{ $appointment->scheduled_at->format('d.m.Y H:i') }}</td><td class="num">{{ number_format($invoice->amount, 2, ',', '.') }} ₺</td></tr>
            @if($invoice->sgk_covered_amount > 0)
                <tr><td>SGK karşılaması</td><td class="num">- {{ number_format($invoice->sgk_covered_amount, 2, ',', '.') }} ₺</td></tr>
            @endif
        </table>

        <table class="total"><tr>
            <td><b>Hastanın ödeyeceği</b><br><br><span class="pill {{ $invoice->status === 'paid' ? 'green' : 'amber' }}">{{ $invoice->status === 'paid' ? 'Ödendi' : 'Ödenmedi' }}</span></td>
            <td class="sum">{{ number_format($invoice->patient_payable_amount, 2, ',', '.') }} ₺</td>
        </tr></table>
    </div>
</body>
</html>
