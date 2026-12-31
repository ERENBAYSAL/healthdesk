@php($verdicts = ['normal' => ['Normal', 'green'], 'high' => ['Yüksek', 'red'], 'low' => ['Düşük', 'amber']])
@php([$verdict, $tone] = $verdicts[$interpretation] ?? ['Anormal', 'red'])
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Laboratuvar Raporu</title>
    <style>
        @include('pdf.partials.document-style')
        .value { font-size: 17px; font-weight: bold; letter-spacing: -0.3px; }
        .note { margin-top: 20px; font-size: 9.5px; line-height: 1.55; }
    </style>
</head>
<body>
    @include('pdf.partials.head', ['kind' => 'Laboratuvar Raporu', 'number' => 'LAB-' . str_pad($labResult->id, 6, '0', STR_PAD_LEFT), 'dateLabel' => 'Tetkik tarihi', 'date' => $labResult->tested_at->format('d.m.Y'), 'source' => 'HealthDesk Laboratuvar Bilgi Sistemi'])
    <div class="page">
        <table class="people"><tr>
            <td><span class="muted">Hasta</span><b>{{ \App\Support\PdfTheme::text($labResult->patient->user->name) }}</b></td>
            <td><span class="muted">İsteyen doktor</span><b>{{ \App\Support\PdfTheme::text($doctor->user->name) }}</b><span class="muted">{{ __('specialties.' . $doctor->specialty) }}</span></td>
        </tr></table>

        <h2>Tetkik sonucu</h2>
        <table class="rows">
            <tr><th style="width: 30%">Tetkik</th><th style="width: 24%">Sonuç</th><th style="width: 26%">Referans aralığı</th><th>Değerlendirme</th></tr>
            <tr>
                <td><strong>{{ \App\Support\PdfTheme::text($labResult->test_name) }}</strong></td>
                <td class="value">{{ \App\Support\PdfTheme::text($labResult->result) }}</td>
                <td>{{ $reference['range'] }}</td>
                <td><span class="pill {{ $tone }}">{{ $verdict }}</span></td>
            </tr>
        </table>

        <p class="note muted">Bu rapor otomatik oluşturulmuştur ve referans değerleri genel popülasyon içindir; kişisel sağlık durumunuza göre yorumlanmalıdır. Kesin değerlendirme için doktorunuza danışın.</p>
    </div>
</body>
</html>
