<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 26px 30px 44px; }
        @include('pdf.partials.style')
        body { font-size: 9px; }
        .head { position: relative; height: 92px; margin: -26px -30px 0; color: #ffffff; }
        .head .band { height: 92px; }
        .brand { position: absolute; left: 30px; top: 18px; font-size: 11px; font-weight: bold; color: #cfe2ff; }
        .title { position: absolute; left: 30px; top: 35px; font-size: 25px; font-weight: bold; letter-spacing: -0.6px; }
        .when { position: absolute; right: 30px; top: 22px; text-align: right; line-height: 1.65; color: #dcebff; }
        .tiles { margin: 14px 0 12px; }
        .tiles td { padding: 9px 14px; background: #f1f6ff; border-right: 8px solid #ffffff; }
        .tiles td:last-child { border-right: 0; }
        .tiles b { display: block; margin-top: 1px; font-size: 15px; letter-spacing: -0.3px; }
        .list th { padding: 8px 9px; background: #0a3aa8; color: #ffffff; text-align: left; font-size: 8.5px; font-weight: bold; }
        .list td { padding: 6.5px 9px; border-bottom: 1px solid #e4ebf5; }
        .list tr.odd td { background: #f7faff; }
        .list td:first-child { font-weight: bold; }
        .list .num { text-align: right; }
        .pill { padding: 1.5px 8px 2.5px; font-size: 8px; }
        .empty { padding: 40px; text-align: center; color: #64748b; }
        .note { margin-top: 10px; padding: 8px 12px; background: #fef0d3; color: #92400e; }
        .foot { position: fixed; left: 0; right: 0; bottom: -24px; font-size: 7.5px; color: #64748b; }
    </style>
</head>
<body>
    <div class="foot">HealthDesk, {{ $title }}</div>
    <div class="head">
        <img class="band" src="{{ \App\Support\PdfTheme::band() }}" alt="">
        <div class="brand">HealthDesk</div>
        <div class="title">{{ $title }}</div>
        <div class="when">
            {{ __('admin.pdf_generated') }}: {{ now()->format('d.m.Y H:i') }}<br>{{ $total }} {{ __('admin.pdf_records') }}
            @if($filters)<br>{{ __('admin.pdf_filter') }}: {{ \App\Support\PdfTheme::text(implode(', ', $filters)) }}@endif
        </div>
    </div>

    <table class="tiles">
        <tr>
            @foreach($summary as [$label, $value])
                <td style="width: {{ 100 / count($summary) }}%"><span class="muted">{{ $label }}</span><b>{{ $value }}</b></td>
            @endforeach
        </tr>
    </table>

    @if($rows === [])
        <div class="empty">{{ __('admin.no_results') }}</div>
    @else
        <table class="list">
            <thead>
                <tr>
                    @foreach($headings as $i => $heading)
                        <th @class(['num' => in_array($kinds[$i], ['money', 'number'], true)])>{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $r => $row)
                    <tr @class(['odd' => $r % 2 === 1])>
                        @foreach($row as $i => $cell)
                            <td @class(['num' => in_array($kinds[$i], ['money', 'number'], true)])>@if($tones[$r][$i])<span class="pill {{ $tones[$r][$i] }}">{{ \App\Support\PdfTheme::text($cell) }}</span>@else{{ \App\Support\PdfTheme::text($cell) }}@endif</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($shown < $total)
        <div class="note">{{ __('admin.pdf_truncated', ['shown' => $shown, 'total' => $total]) }}</div>
    @endif
</body>
</html>
