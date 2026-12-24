<?php

namespace App\Modules\Sarpras\Services;

use ZipArchive;

/**
 * Generator & parser XLSX multi-sheet ringan menggunakan ZipArchive + XML bawaan PHP.
 * Tanpa dependency Composer tambahan (hemat inode shared hosting).
 */
class MasterXlsxService
{
    /**
     * Membuat file .xlsx sementara berisi beberapa sheet dan mengembalikan path-nya.
     * @param array<string, array<int, array<int, string|int|float>>> $sheets
     */
    public static function createTempWorkbook(array $sheets): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'sarpras_xlsx_') . '.xlsx';
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file Excel.');
        }

        $sheetNames = array_keys($sheets);

        // [Content_Types].xml
        $overrides = '';
        foreach ($sheetNames as $i => $name) {
            $idx = $i + 1;
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $idx . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $overrides
            . '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // _rels/.rels
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>'
        );

        // xl/workbook.xml & xl/_rels/workbook.xml.rels
        $sheetTags = '';
        $wbRels = '';
        foreach ($sheetNames as $i => $name) {
            $idx = $i + 1;
            $safeName = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetTags .= '<sheet name="' . $safeName . '" sheetId="' . $idx . '" r:id="rId' . $idx . '"/>';
            $wbRels .= '<Relationship Id="rId' . $idx . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $idx . '.xml"/>';
        }

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetTags . '</sheets>'
            . '</workbook>'
        );
        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $wbRels
            . '</Relationships>'
        );

        // Worksheets
        foreach (array_values($sheets) as $i => $rows) {
            $idx = $i + 1;
            $sheetData = '';
            foreach ($rows as $rIdx => $cols) {
                $rNum = $rIdx + 1;
                $cells = '';
                foreach ($cols as $cIdx => $val) {
                    $colLetter = self::colIndexToLetter($cIdx);
                    $safeVal = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cells .= '<c r="' . $colLetter . $rNum . '" t="inlineStr"><is><t>' . $safeVal . '</t></is></c>';
                }
                $sheetData .= '<row r="' . $rNum . '">' . $cells . '</row>';
            }

            $zip->addFromString("xl/worksheets/sheet{$idx}.xml",
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<sheetData>' . $sheetData . '</sheetData>'
                . '</worksheet>'
            );
        }

        $zip->close();
        return $tmpFile;
    }

    /**
     * Membaca semua sheet dari file .xlsx menjadi array asosiatif [sheetName => rows[]].
     * @return array<string, array<int, array<int, string>>>
     */
    public static function readWorkbook(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('File Excel (.xlsx) tidak dapat dibuka.');
        }

        // Shared strings (opsional)
        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $ss = @simplexml_load_string($ssXml);
            if ($ss) {
                foreach ($ss->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string) $run->t;
                        }
                        $sharedStrings[] = $buf;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // Mapping rId -> target path
        $relMap = [];
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml !== false) {
            $rels = @simplexml_load_string($relsXml);
            if ($rels) {
                foreach ($rels->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = ltrim((string) $rel['Target'], '/');
                    if (! str_starts_with($target, 'xl/')) {
                        $target = 'xl/' . $target;
                    }
                    $relMap[$id] = $target;
                }
            }
        }

        $result = [];
        $wbXml = $zip->getFromName('xl/workbook.xml');
        if ($wbXml !== false) {
            $wb = @simplexml_load_string($wbXml);
            if ($wb) {
                $namespaces = $wb->getNamespaces(true);
                $rNs = $namespaces['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
                foreach ($wb->sheets->sheet as $sheet) {
                    $name = (string) $sheet['name'];
                    $rId = (string) $sheet->attributes($rNs)->id;
                    $target = $relMap[$rId] ?? '';
                    if ($target === '') {
                        continue;
                    }
                    $sheetXml = $zip->getFromName($target);
                    if ($sheetXml === false) {
                        continue;
                    }
                    $result[$name] = self::parseWorksheet($sheetXml, $sharedStrings);
                }
            }
        }

        $zip->close();
        return $result;
    }

    private static function parseWorksheet(string $xml, array $sharedStrings): array
    {
        $sx = @simplexml_load_string($xml);
        if (! $sx || ! isset($sx->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $rowVals = [];
            $maxCol = -1;
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colLetters = preg_replace('/\d+/', '', $ref);
                $cIdx = self::colLetterToIndex($colLetters);
                $maxCol = max($maxCol, $cIdx);

                $type = (string) $cell['t'];
                $val = '';
                if ($type === 's') {
                    $sIdx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowVals[$cIdx] = trim($val);
            }
            if ($maxCol >= 0) {
                $dense = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $dense[$i] = $rowVals[$i] ?? '';
                }
                $rows[] = $dense;
            }
        }

        return $rows;
    }

    private static function colIndexToLetter(int $index): string
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr($index % 26 + 65) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    private static function colLetterToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }
}
