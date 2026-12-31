<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Ek paket kullanmadan bicimli tek sayfalik Excel (.xlsx) dosyasi uretir. */
class Xlsx
{
    /** Hucre bicimleri: her tur once duz, sonra zeminli satir icin tanimlanir. */
    private const KINDS = ['text', 'date', 'datetime', 'money', 'number', 'green', 'amber', 'red', 'blue', 'gray'];

    private const TONES = [
        'green' => ['FF047857', 'FFDDF7EC'], 'amber' => ['FFB45309', 'FFFEF0D3'], 'red' => ['FFB91C1C', 'FFFDE4E4'],
        'blue' => ['FF0A4FC4', 'FFE3EEFF'], 'gray' => ['FF64748B', 'FFEEF2F7'],
    ];

    private const HEADER_ROW = 4;

    /**
     * @param  list<array{0: string, 1: string}>  $columns
     * @param  iterable<list<mixed>>  $rows
     */
    public static function build(string $title, string $meta, array $columns, iterable $rows): string
    {
        $last = self::column(count($columns) - 1);
        $widths = array_map(fn (array $column) => self::length($column[0]) + 6, $columns);
        $totals = array_fill(0, count($columns), 0.0);
        $body = '';
        $line = self::HEADER_ROW;

        foreach ($rows as $row) {
            $line++;
            $cells = '';

            foreach ($row as $i => $value) {
                $kind = $columns[$i][1];
                $widths[$i] = max($widths[$i], self::length(AdminExport::text($kind, $value)) + 4);
                $kind === 'money' && $totals[$i] += (float) $value;
                $cells .= self::cell(self::column($i) . $line, $kind, $value, $line % 2 === 0);
            }

            $body .= '<row r="' . $line . '" ht="21" customHeight="1">' . $cells . '</row>';
        }

        $end = max($line, self::HEADER_ROW + 1);
        $hasRows = $line > self::HEADER_ROW;

        if ($hasRows && in_array('money', array_column($columns, 1), true)) {
            $body .= self::totalRow($columns, $totals, $line);
        }

        $head = self::textRow(1, 38, $title, 1, count($columns)) . self::textRow(2, 22, $meta, 2, count($columns))
            . '<row r="3" ht="8" customHeight="1"/>'
            . '<row r="' . self::HEADER_ROW . '" ht="26" customHeight="1">'
            . implode('', array_map(fn (array $column, int $i) => self::string(self::column($i) . self::HEADER_ROW, $column[1] === 'money' || $column[1] === 'number' ? 4 : 3, $column[0]), $columns, array_keys($columns)))
            . '</row>';

        $cols = implode('', array_map(fn (int $width, int $i) => sprintf('<col min="%d" max="%1$d" width="%d" customWidth="1"/>', $i + 1, min(46, max(13, $width))), $widths, array_keys($widths)));
        $range = 'A' . self::HEADER_ROW . ':' . $last . $end;

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetPr><tabColor rgb="FF1A63F5"/><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="' . self::HEADER_ROW . '" topLeftCell="A' . (self::HEADER_ROW + 1) . '" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A5" sqref="A5"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/><cols>' . $cols . '</cols><sheetData>' . $head . $body . '</sheetData>'
            . '<autoFilter ref="' . $range . '"/><mergeCells count="2"><mergeCell ref="A1:' . $last . '1"/><mergeCell ref="A2:' . $last . '2"/></mergeCells>'
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/><pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';

        $name = self::escape(mb_substr(trim((string) preg_replace('~[\\\\/?*\[\]:\']~u', ' ', $title)) ?: 'HealthDesk', 0, 31));
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

        return self::zip([
            '[Content_Types].xml' => $xml . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $xml . '<workbook xmlns="' . $main . '" xmlns:r="' . $rel . '"><sheets><sheet name="' . $name . '" sheetId="1" r:id="rId1"/></sheets><definedNames>'
                . '<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . $name . '\'!$A$' . self::HEADER_ROW . ':$' . $last . '$' . $end . '</definedName>'
                . '<definedName name="_xlnm.Print_Titles" localSheetId="0">\'' . $name . '\'!$' . self::HEADER_ROW . ':$' . self::HEADER_ROW . '</definedName></definedNames></workbook>',
            'xl/_rels/workbook.xml.rels' => $xml . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => $xml . self::styles($main),
            'xl/worksheets/sheet1.xml' => $sheet,
        ]);
    }

    /** @param list<array{0: string, 1: string}> $columns @param list<float> $totals */
    private static function totalRow(array $columns, array $totals, int $line): string
    {
        $row = $line + 1;
        $cells = '';

        foreach ($columns as $i => [, $kind]) {
            $ref = self::column($i);
            $cells .= $kind === 'money'
                ? '<c r="' . $ref . $row . '" s="6"><f>SUBTOTAL(109,' . $ref . (self::HEADER_ROW + 1) . ':' . $ref . $line . ')</f><v>' . round($totals[$i], 2) . '</v></c>'
                : ($i === 0 ? self::string($ref . $row, 5, __('admin.export_total')) : '<c r="' . $ref . $row . '" s="5"/>');
        }

        return '<row r="' . $row . '" ht="26" customHeight="1">' . $cells . '</row>';
    }

    private static function textRow(int $row, int $height, string $text, int $style, int $columns): string
    {
        $rest = implode('', array_map(fn (int $i) => '<c r="' . self::column($i) . $row . '" s="' . $style . '"/>', $columns > 1 ? range(1, $columns - 1) : []));

        return '<row r="' . $row . '" ht="' . $height . '" customHeight="1">' . self::string('A' . $row, $style, $text) . $rest . '</row>';
    }

    private static function cell(string $ref, string $kind, mixed $value, bool $band): string
    {
        if (is_array($value)) {
            return self::string($ref, self::style($value[1], $band), (string) $value[0]);
        }

        if ($value === null || $value === '') {
            return self::string($ref, self::style('text', $band), '—');
        }

        return match ($kind) {
            'money', 'number' => '<c r="' . $ref . '" s="' . self::style($kind, $band) . '"><v>' . (float) $value . '</v></c>',
            'date', 'datetime' => '<c r="' . $ref . '" s="' . self::style($kind, $band) . '"><v>' . self::serial(Carbon::parse($value), $kind === 'datetime') . '</v></c>',
            default => self::string($ref, self::style('text', $band), (string) $value),
        };
    }

    private static function string(string $ref, int $style, string $text): string
    {
        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::escape($text) . '</t></is></c>';
    }

    private static function style(string $kind, bool $band): int
    {
        return 7 + 2 * (int) array_search($kind, self::KINDS, true) + ($band ? 1 : 0);
    }

    private static function serial(Carbon $at, bool $time): float|int
    {
        $days = intdiv(gmmktime(0, 0, 0, $at->month, $at->day, $at->year), 86400) + 25569;

        return $time ? round($days + ($at->hour * 60 + $at->minute) / 1440, 10) : $days;
    }

    private static function styles(string $main): string
    {
        $font = fn (int $size, string $color, bool $bold = false) => '<font>' . ($bold ? '<b/>' : '') . '<sz val="' . $size . '"/><color rgb="' . $color . '"/><name val="Calibri"/><family val="2"/></font>';
        $fill = fn (string $color) => '<fill><patternFill patternType="solid"><fgColor rgb="' . $color . '"/><bgColor indexed="64"/></patternFill></fill>';
        $xf = fn (int $format, int $fontId, int $fillId, int $border, string $align = 'left', int $indent = 1) => '<xf numFmtId="' . $format . '" fontId="' . $fontId . '" fillId="' . $fillId . '" borderId="' . $border . '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $align . '" vertical="center"' . ($align === 'center' ? '' : ' indent="' . $indent . '"') . '/></xf>';

        $fonts = [$font(11, 'FF0B1F3F'), $font(20, 'FFFFFFFF', true), $font(11, 'FFDCEBFF'), $font(11, 'FFFFFFFF', true), $font(11, 'FF071B3B', true)];
        $fills = ['<fill><patternFill patternType="none"/></fill>', '<fill><patternFill patternType="gray125"/></fill>', $fill('FF0A3AA8'), $fill('FF1A63F5'), $fill('FFF3F7FF'), $fill('FFDCE9FF')];

        $xfs = ['<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>', $xf(0, 1, 2, 0), $xf(0, 2, 2, 0), $xf(0, 3, 3, 0), $xf(0, 3, 3, 0, 'right'), $xf(0, 4, 5, 0), $xf(166, 4, 5, 0, 'right')];
        $formats = ['date' => 164, 'datetime' => 165, 'money' => 166, 'number' => 3];

        foreach (self::KINDS as $kind) {
            if (isset(self::TONES[$kind])) {
                $fonts[] = $font(11, self::TONES[$kind][0], true);
                $fills[] = $fill(self::TONES[$kind][1]);
                $style = $xf(0, count($fonts) - 1, count($fills) - 1, 1, 'center');
                array_push($xfs, $style, $style);

                continue;
            }

            foreach ([0, 4] as $fillId) {
                $xfs[] = $xf($formats[$kind] ?? 49, 0, $fillId, 1, in_array($kind, ['money', 'number'], true) ? 'right' : 'left');
            }
        }

        return '<styleSheet xmlns="' . $main . '"><numFmts count="3"><numFmt numFmtId="164" formatCode="dd\.mm\.yyyy"/><numFmt numFmtId="165" formatCode="dd\.mm\.yyyy\ hh:mm"/><numFmt numFmtId="166" formatCode="#,##0.00\ &quot;₺&quot;"/></numFmts>'
            . '<fonts count="' . count($fonts) . '">' . implode('', $fonts) . '</fonts><fills count="' . count($fills) . '">' . implode('', $fills) . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top/><bottom style="thin"><color rgb="FFDFE8F5"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="' . count($xfs) . '">' . implode('', $xfs) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private static function column(int $index): string
    {
        return $index < 26 ? chr(65 + $index) : self::column(intdiv($index, 26) - 1) . chr(65 + $index % 26);
    }

    /** Cince ve Japonca karakterler iki harf genisligindedir. */
    private static function length(string $text): int
    {
        return mb_strwidth($text);
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** @param array<string, string> $files */
    private static function zip(array $files): string
    {
        $data = '';
        $directory = '';

        foreach ($files as $name => $content) {
            $packed = (string) gzdeflate($content, 6);
            $header = pack('vvvvvVVVvv', 20, 0x0800, 8, 0, 33, crc32($content), strlen($packed), strlen($content), strlen($name), 0);
            $directory .= "PK\x01\x02" . pack('v', 20) . $header . pack('vvvVV', 0, 0, 0, 0, strlen($data)) . $name;
            $data .= "PK\x03\x04" . $header . $name . $packed;
        }

        return $data . $directory . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($directory), strlen($data), 0);
    }
}
