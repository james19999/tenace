<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Minimal multi-sheet .xlsx writer (no external dependency).
 *
 * Each sheet: ['name' => string, 'title' => ?string, 'meta' => list<string>, 'headers' => list<string>, 'rows' => list<list<mixed>>, 'widths' => list<int>]
 */
final class SimpleXlsxWriter
{
    private const STYLE_TEXT = 0;
    private const STYLE_HEADER = 1;
    private const STYLE_TITLE = 2;
    private const STYLE_NUMBER = 3;
    private const STYLE_META = 4;

    /** @param list<array> $sheets */
    public static function download(string $filename, array $sheets): BinaryFileResponse
    {
        abort_unless(class_exists(\ZipArchive::class), 500, 'L’extension PHP ZipArchive est requise pour créer le fichier Excel.');
        $path = tempnam(sys_get_temp_dir(), 'tenace-xlsx-');
        abort_if($path === false, 500, 'Impossible de préparer le fichier Excel.');
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            abort(500, 'Impossible de créer le fichier Excel.');
        }

        $sheetEntries = '';
        $relationships = '';
        $overrides = '';
        $usedNames = [];
        foreach (array_values($sheets) as $index => $sheet) {
            $number = $index + 1;
            $name = self::sheetName($sheet['name'] ?? 'Feuille '.$number, $usedNames);
            $sheetEntries .= '<sheet name="'.self::xml($name).'" sheetId="'.$number.'" r:id="rId'.$number.'"/>';
            $relationships .= '<Relationship Id="rId'.$number.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$number.'.xml"/>';
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$number.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$number.'.xml', self::sheetXml($sheet));
        }
        $styleRel = count($sheets) + 1;

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides.'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$sheetEntries.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relationships
            .'<Relationship Id="rId'.$styleRel.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private static function sheetXml(array $sheet): string
    {
        $rows = [];
        if (! empty($sheet['title'])) {
            $rows[] = [[$sheet['title'], self::STYLE_TITLE]];
        }
        foreach ($sheet['meta'] ?? [] as $line) {
            $rows[] = [[$line, self::STYLE_META]];
        }
        if ($rows) {
            $rows[] = [];
        }
        $headerRow = null;
        if (! empty($sheet['headers'])) {
            $rows[] = array_map(fn ($header) => [$header, self::STYLE_HEADER], $sheet['headers']);
            $headerRow = count($rows);
        }
        foreach ($sheet['rows'] ?? [] as $values) {
            $rows[] = array_map(fn ($value) => [$value, null], array_values($values));
        }

        $columns = max(1, count($sheet['headers'] ?? []), ...array_map('count', $rows ?: [[]]));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        if ($headerRow) {
            $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        }
        $xml .= '<cols>';
        for ($column = 1; $column <= $columns; $column++) {
            $width = $sheet['widths'][$column - 1] ?? 18;
            $xml .= '<col min="'.$column.'" max="'.$column.'" width="'.$width.'" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        foreach ($rows as $rowIndex => $cells) {
            $excelRow = $rowIndex + 1;
            $xml .= '<row r="'.$excelRow.'">';
            foreach ($cells as $columnIndex => [$value, $style]) {
                $reference = self::column($columnIndex + 1).$excelRow;
                if ($value === null || $value === '') {
                    continue;
                }
                if ((is_int($value) || (is_float($value) && is_finite($value))) && $style === null) {
                    $xml .= '<c r="'.$reference.'" s="'.self::STYLE_NUMBER.'"><v>'.$value.'</v></c>';
                    continue;
                }
                $text = (string) $value;
                if ($style === null && preg_match('/^[=+@\-]/', ltrim($text))) {
                    $text = "'".$text;
                }
                $xml .= '<c r="'.$reference.'" t="inlineStr" s="'.($style ?? self::STYLE_TEXT).'"><is><t xml:space="preserve">'.self::xml($text).'</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            .'<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="15"/><color rgb="FF8C1D1B"/><name val="Calibri"/></font><font><i/><sz val="10"/><color rgb="FF5F6B80"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF8C1D1B"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs></styleSheet>';
    }

    private static function sheetName(string $name, array &$used): string
    {
        $clean = mb_substr(trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name)) ?: 'Feuille', 0, 31);
        $candidate = $clean;
        $suffix = 2;
        while (in_array(mb_strtolower($candidate), $used, true)) {
            $candidate = mb_substr($clean, 0, 28).' '.$suffix++;
        }
        $used[] = mb_strtolower($candidate);

        return $candidate;
    }

    private static function column(int $number): string
    {
        $column = '';
        while ($number > 0) {
            $number--;
            $column = chr(65 + ($number % 26)).$column;
            $number = intdiv($number, 26);
        }

        return $column;
    }

    private static function xml(string $value): string
    {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
