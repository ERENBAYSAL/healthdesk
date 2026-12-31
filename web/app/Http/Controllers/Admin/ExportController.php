<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminExport;
use App\Support\Xlsx;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /** Excel bu dillerde ondalik ayraci virgul oldugu icin sutunlari noktali virgulle ayirir. */
    private const SEMICOLON_LOCALES = ['tr', 'de', 'fr', 'ru', 'es', 'it'];

    public function csv(Request $request, string $type): StreamedResponse
    {
        $export = AdminExport::make($type, $request);
        $separator = in_array(app()->getLocale(), self::SEMICOLON_LOCALES, true) ? ';' : ',';

        return response()->streamDownload(function () use ($export, $separator) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            $this->putCsv($handle, $export->headings(), $separator);

            foreach ($export->query->lazy(500) as $model) {
                $this->putCsv($handle, array_map(fn (string $text) => $text === '—' ? '' : $text, $this->texts($export, $model)), $separator);
            }

            fclose($handle);
        }, $this->fileName($export, 'csv'), ['Content-Type' => 'text/csv']);
    }

    public function excel(Request $request, string $type): Response
    {
        $export = AdminExport::make($type, $request);
        $rows = $export->query->get()->map($export->row);

        $content = Xlsx::build('HealthDesk  ' . $export->title, $this->meta($export, $rows->count()), $export->columns, $rows);

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $this->fileName($export, 'xlsx') . '"',
        ]);
    }

    public function pdf(Request $request, string $type): Response
    {
        // PDF yazi tipi Arapca, Cince ve Japonca basliklari cizemez; bu dillerde basliklar Ingilizce olur.
        if (in_array(app()->getLocale(), ['ar', 'zh', 'ja'], true)) {
            app()->setLocale('en');
        }

        $export = AdminExport::make($type, $request);
        $total = (clone $export->query)->reorder()->count();
        $models = $export->query->limit(max(1, (int) config('exports.max_rows', 1000)))->get();

        $pdf = Pdf::loadView('pdf.table', [
            'title' => $export->title,
            'headings' => $export->headings(),
            'kinds' => array_column($export->columns, 1),
            'rows' => $models->map(fn ($model) => $this->texts($export, $model))->all(),
            'tones' => $models->map(fn ($model) => array_map(fn ($value) => is_array($value) ? $value[1] : null, ($export->row)($model)))->all(),
            'summary' => $export->summary,
            'total' => $total,
            'shown' => $models->count(),
            'filters' => $export->filters,
        ])->setPaper('a4', 'landscape');

        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_text($canvas->get_width() - 62, $canvas->get_height() - 27, '{PAGE_NUM} / {PAGE_COUNT}', $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.39, 0.45, 0.55]);

        return $pdf->download($this->fileName($export, 'pdf'));
    }

    /** @return list<string> */
    private function texts(AdminExport $export, mixed $model): array
    {
        return array_map(fn (array $column, mixed $value) => AdminExport::text($column[1], $value), $export->columns, ($export->row)($model));
    }

    private function meta(AdminExport $export, int $count): string
    {
        $parts = [__('admin.pdf_generated') . ': ' . now()->format('d.m.Y H:i'), $count . ' ' . __('admin.pdf_records')];

        if ($export->filters !== []) {
            $parts[] = __('admin.pdf_filter') . ': ' . implode(', ', $export->filters);
        }

        return implode('     ', $parts);
    }

    private function fileName(AdminExport $export, string $extension): string
    {
        return $export->file . '-' . now()->format('Ymd') . '.' . $extension;
    }

    /** @param resource $handle @param list<string> $cells */
    private function putCsv($handle, array $cells, string $separator): void
    {
        fputcsv($handle, array_map(
            // Excel ve Sheets, "=", "+", "-", "@" ile baslayan hucreleri formul olarak calistirir.
            fn (string $value) => preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value,
            $cells,
        ), $separator, '"', '');
    }
}
