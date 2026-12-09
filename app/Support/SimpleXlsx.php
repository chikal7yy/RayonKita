<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis file .xlsx sederhana (tanpa library tambahan, hanya ext-zip).
 * Cukup untuk laporan tabel: beberapa sheet, baris judul, angka dan teks.
 *
 * Pemakaian:
 *   $x = new SimpleXlsx();
 *   $x->addSheet('Aktivitas', ['Nama', 'Nominal'], [['Andi', 15000], ['Budi', 20000]]);
 *   $x->save('/path/file.xlsx');
 */
class SimpleXlsx
{
    /** @var array<int, array{name:string, header:array, rows:array}> */
    private array $sheets = [];

    public function addSheet(string $name, array $header, array $rows): static
    {
        $name = trim(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $name));
        $this->sheets[] = [
            'name' => mb_substr($name === '' ? 'Sheet' . (count($this->sheets) + 1) : $name, 0, 31),
            'header' => $header,
            'rows' => $rows,
        ];

        return $this;
    }

    public function save(string $path): void
    {
        if (! $this->sheets) {
            throw new RuntimeException('Minimal satu sheet diperlukan.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak bisa membuat file Excel.');
        }

        $contentTypes = '';
        $workbookSheets = '';
        $workbookRels = '';

        foreach ($this->sheets as $i => $sheet) {
            $n = $i + 1;
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="' . $this->esc($sheet['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $workbookRels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
            $zip->addFromString('xl/worksheets/sheet' . $n . '.xml', $this->sheetXml($sheet));
        }

        $styleRel = count($this->sheets) + 1;
        $workbookRels .= '<Relationship Id="rId' . $styleRel . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";

        $zip->addFromString('[Content_Types].xml', $head
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $contentTypes
            . '</Types>');

        $zip->addFromString('_rels/.rels', $head
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', $head
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', $head
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $workbookRels . '</Relationships>');

        // Style 0 = biasa, 1 = judul kolom (tebal, putih di atas hijau), 2 = angka ribuan 2 desimal.
        $zip->addFromString('xl/styles.xml', $head
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF064E3B"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>');

        $zip->close();
    }

    private function sheetXml(array $sheet): string
    {
        $count = count($sheet['header']);
        $cols = '';
        for ($c = 0; $c < $count; $c++) {
            $width = max(12, min(40, $this->maxLen($sheet, $c) + 2));
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $width . '" customWidth="1"/>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>' . $cols . '</cols><sheetData>';

        $xml .= $this->rowXml(1, $sheet['header'], 1);
        foreach ($sheet['rows'] as $i => $row) {
            $xml .= $this->rowXml($i + 2, array_values($row), 0);
        }

        return $xml . '</sheetData></worksheet>';
    }

    private function rowXml(int $rowNumber, array $cells, int $style): string
    {
        $xml = '<row r="' . $rowNumber . '">';
        foreach (array_values($cells) as $c => $value) {
            $ref = $this->colLetter($c) . $rowNumber;
            if ($value === null || $value === '') {
                $xml .= '<c r="' . $ref . '" s="' . $style . '"/>';
            } elseif (is_int($value) || is_float($value)) {
                $s = $style === 0 && is_float($value) ? 2 : $style;
                $xml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $value . '</v></c>';
            } else {
                $xml .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $this->esc((string) $value) . '</t></is></c>';
            }
        }

        return $xml . '</row>';
    }

    private function maxLen(array $sheet, int $col): int
    {
        $max = mb_strlen((string) ($sheet['header'][$col] ?? ''));
        foreach ($sheet['rows'] as $row) {
            $row = array_values($row);
            $max = max($max, mb_strlen((string) ($row[$col] ?? '')));
        }

        return $max;
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        for ($i = $index; $i >= 0; $i = intdiv($i, 26) - 1) {
            $letter = chr(65 + $i % 26) . $letter;
        }

        return $letter;
    }

    private function esc(string $text): string
    {
        // Buang karakter kontrol yang tidak valid di XML, lalu escape.
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
