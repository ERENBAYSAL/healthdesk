<div class="foot"><span>{{ now()->format('d.m.Y H:i') }}</span>{{ $source ?? 'HealthDesk Hasta Portalı üzerinden oluşturulmuştur.' }}</div>
<div class="head">
    <img class="band" src="{{ \App\Support\PdfTheme::band() }}" alt="">
    <div class="brand">HealthDesk</div>
    <div class="kind">{{ $kind }}</div>
    <div class="number"><b>{{ $number }}</b><br>{{ $dateLabel }}: {{ $date }}</div>
</div>
