<?php

namespace App\Support;

use Closure;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * تصدير جدول لملف Excel حقيقي (.xlsx) من غير أي مكتبة خارجية.
 * - الورقة من اليمين لليسار، والعناوين مثبّتة فوق، وفيها فلتر.
 * - المبالغ أرقام حقيقية (Excel يقدر يجمعها)، مش نصوص.
 * - لو إضافة zip مش موجودة في PHP، يطلع ملف CSV يفتح في Excel بالعربي سليم.
 *
 * الأعمدة: [['العنوان', 'النوع'], ...] والأنواع: text, int, money
 */
final class SpreadsheetExport
{
    private const STYLE_TEXT = 0;
    private const STYLE_HEADER = 1;
    private const STYLE_MONEY = 2;
    private const STYLE_INT = 3;
    private const STYLE_TITLE = 4;
    private const STYLE_TOTAL_MONEY = 5;
    private const STYLE_TOTAL_TEXT = 6;
    private const STYLE_SUBTITLE = 7;

    /**
     * @param  list<array{0: string, 1?: string}>  $columns
     * @param  iterable<array<int, mixed>>  $rows
     * @param  array<int, mixed>|Closure|null  $totals  سطر المجموع في الآخر (اختياري). لو Closure تتنفذ بعد السطور
     */
    public static function download(string $filename, string $title, array $columns, iterable $rows, array|Closure|null $totals = null): BinaryFileResponse|StreamedResponse
    {
        $filename .= '-'.now()->format('Y-m-d');

        if (! class_exists(ZipArchive::class)) {
            return self::csv($filename, $columns, $rows, $totals);
        }

        $path = self::buildXlsx($title, $columns, $rows, $totals);

        return response()
            ->download($path, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /**
     * @param  list<array{0: string, 1?: string}>  $columns
     * @param  iterable<array<int, mixed>>  $rows
     * @param  array<int, mixed>|Closure|null  $totals
     */
    public static function buildXlsx(string $title, array $columns, iterable $rows, array|Closure|null $totals = null): string
    {
        $count = count($columns);
        $last = self::col($count - 1);
        $types = array_map(fn ($c) => $c[1] ?? 'text', $columns);
        $widths = array_map(fn ($c) => mb_strlen($c[0]) + 4, $columns);

        // البيانات نكتبوها لملف مؤقت سطر سطر (باش ما نستهلكوش الذاكرة لو البيانات كبيرة)
        $body = tmpfile();
        $r = 3;

        // سطر العناوين
        fwrite($body, '<row r="'.$r.'">');
        foreach ($columns as $i => $column) {
            fwrite($body, self::textCell(self::col($i).$r, $column[0], self::STYLE_HEADER));
        }
        fwrite($body, '</row>');

        foreach ($rows as $row) {
            $r++;
            fwrite($body, '<row r="'.$r.'">');
            foreach (array_values($row) as $i => $value) {
                if ($i >= $count) {
                    break;
                }
                fwrite($body, self::cell(self::col($i).$r, $value, $types[$i], false));
                $widths[$i] = max($widths[$i], mb_strlen((string) $value) + 2);
            }
            fwrite($body, '</row>');
        }
        $lastDataRow = $r;

        $totals = $totals instanceof Closure ? $totals() : $totals;
        if ($totals !== null) {
            $r++;
            fwrite($body, '<row r="'.$r.'">');
            foreach (array_values($totals) as $i => $value) {
                if ($i < $count && $value !== null && $value !== '') {
                    fwrite($body, self::cell(self::col($i).$r, $value, $types[$i], true));
                }
            }
            fwrite($body, '</row>');
        }

        $cols = '';
        foreach ($widths as $i => $width) {
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.min(max($width, 8), 60).'" customWidth="1"/>';
        }

        $subtitle = config('company.name').' — تاريخ التصدير: '.now()->format('Y-m-d H:i');

        $sheetPath = tempnam(sys_get_temp_dir(), 'xlsx');
        $sheet = fopen($sheetPath, 'w');
        fwrite($sheet, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetViews><sheetView rightToLeft="1" workbookViewId="0">'
            .'<pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .'<cols>'.$cols.'</cols><sheetData>'
            .'<row r="1" ht="26" customHeight="1">'.self::textCell('A1', $title, self::STYLE_TITLE).'</row>'
            .'<row r="2">'.self::textCell('A2', $subtitle, self::STYLE_SUBTITLE).'</row>');
        rewind($body);
        stream_copy_to_stream($body, $sheet);
        fclose($body);
        fwrite($sheet, '</sheetData>'
            .($lastDataRow > 3 ? '<autoFilter ref="A3:'.$last.$lastDataRow.'"/>' : '')
            .'<mergeCells count="2"><mergeCell ref="A1:'.$last.'1"/><mergeCell ref="A2:'.$last.'2"/></mergeCells>'
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>');
        fclose($sheet);

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', self::contentTypes());
        $zip->addFromString('_rels/.rels', self::rootRels());
        $zip->addFromString('xl/workbook.xml', self::workbook($title));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels());
        $zip->addFromString('xl/styles.xml', self::styles());
        $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetPath);

        return $path;
    }

    // بديل لو ما فيش zip: CSV فيه علامة BOM باش Excel يقرا العربي صح
    private static function csv(string $filename, array $columns, iterable $rows, array|Closure|null $totals): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows, $totals) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn ($c) => $c[0], $columns));
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safeCsv'], array_values($row)));
            }
            $totals = $totals instanceof Closure ? $totals() : $totals;
            if ($totals !== null) {
                fputcsv($out, array_map([self::class, 'safeCsv'], array_values($totals)));
            }
            fclose($out);
        }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // حماية: نص يبدا بـ = أو + ممكن Excel يشغّله كمعادلة خبيثة
    private static function safeCsv(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }

    private static function cell(string $ref, mixed $value, string $type, bool $total): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (in_array($type, ['money', 'int'], true) && is_numeric($value)) {
            $style = $type === 'money'
                ? ($total ? self::STYLE_TOTAL_MONEY : self::STYLE_MONEY)
                : ($total ? self::STYLE_TOTAL_TEXT : self::STYLE_INT);

            return '<c r="'.$ref.'" s="'.$style.'"><v>'.($type === 'int' ? (int) $value : round((float) $value, 3)).'</v></c>';
        }

        return self::textCell($ref, (string) $value, $total ? self::STYLE_TOTAL_TEXT : self::STYLE_TEXT);
    }

    private static function textCell(string $ref, string $text, int $style): string
    {
        // نشيلوا الرموز اللي XML ما يقبلهاش
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '';

        return '<c r="'.$ref.'" t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'
            .htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
    }

    // رقم العمود ← حرف: 0 ← A ، 26 ← AA
    private static function col(int $index): string
    {
        $name = '';
        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $name = chr(65 + ($index - 1) % 26).$name;
        }

        return $name;
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbook(string $title): string
    {
        // اسم الورقة: 31 حرف كحد أقصى، ومن غير رموز ممنوعة
        $name = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $title) ?? 'Sheet1', 0, 31);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView/></bookViews>'
            .'<sheets><sheet name="'.htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Arial"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            .'<font><b/><sz val="15"/><color rgb="FF0A58CA"/><name val="Arial"/></font>'
            .'<font><b/><sz val="11"/><name val="Arial"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF0A58CA"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF3CD"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFDEE2E6"/></left><right style="thin"><color rgb="FFDEE2E6"/></right>'
            .'<top style="thin"><color rgb="FFDEE2E6"/></top><bottom style="thin"><color rgb="FFDEE2E6"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment vertical="center" readingOrder="2"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1" readingOrder="2"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right" vertical="center" readingOrder="2"/></xf>'
            .'<xf numFmtId="164" fontId="3" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment readingOrder="2"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="right" readingOrder="2"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
