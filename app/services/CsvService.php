<?php

declare(strict_types=1);

namespace Vts\Services;

/**
 * CSV parsing and import helpers.
 */
class CsvService
{
    /**
     * Parse CSV content into an array of associative rows (first row = header).
     * Returns [headers[], rows[]] where rows are associative.
     */
    public static function parse(string $content, bool $skipEmpty = true): array
    {
        // Strip BOM
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }
        // Normalize line endings
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $lines = explode("\n", $content);

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $row = str_getcsv($line);
            // Normalize: trim values, drop fully-empty rows
            $row = array_map('trim', $row);
            if ($skipEmpty && implode('', $row) === '') {
                continue;
            }
            $rows[] = $row;
        }
        if (empty($rows)) {
            return [[], []];
        }

        $header = array_map(function ($h) {
            return strtolower(preg_replace('/[^A-Za-z0-9_]+/', '_', $h));
        }, array_shift($rows));

        $data = [];
        foreach ($rows as $row) {
            $assoc = [];
            foreach ($header as $i => $col) {
                $assoc[$col] = $row[$i] ?? '';
            }
            $data[] = $assoc;
        }
        return [$header, $data];
    }

    /**
     * Parse an XLSX worksheet (first sheet) into the same [headers, rows]
     * shape as parse(). Uses PHP's Zip + DOM extensions only — no Composer
     * spreadsheet dependency is required.
     *
     * Numbers are returned exactly as stored, so "0" and blank stay distinct.
     * Shared strings, inline strings and cached formula values are supported.
     */
    public static function parseXlsx(string $content, bool $skipEmpty = true): array
    {
        if (!str_starts_with($content, "PK\x03\x04")) {
            throw new \RuntimeException('Invalid XLSX file (missing ZIP signature).');
        }
        if (strlen($content) > 20 * 1024 * 1024) {
            throw new \RuntimeException('XLSX file is too large (20 MB limit).');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'vts_xlsx_');
        if ($tmp === false) {
            throw new \RuntimeException('Could not create a temporary file for XLSX parsing.');
        }
        file_put_contents($tmp, $content);

        $zip = new \ZipArchive();
        if ($zip->open($tmp) !== true) {
            @unlink($tmp);
            throw new \RuntimeException('Could not open XLSX archive.');
        }

        try {
            $shared = self::xlsxSharedStrings($zip);
            $sheet = self::xlsxFirstSheetPath($zip);
            $xml = $sheet !== null ? $zip->getFromName($sheet) : false;
            if ($xml === false || $xml === '') {
                throw new \RuntimeException('XLSX workbook has no readable worksheet.');
            }

            $doc = new \DOMDocument();
            $prev = libxml_use_internal_errors(true);
            $loaded = $doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            if (!$loaded) {
                throw new \RuntimeException('Invalid XLSX worksheet XML.');
            }

            $xpath = new \DOMXPath($doc);
            $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $rawRows = [];
            $rowNodes = $xpath->query('//m:sheetData/m:row');
            if ($rowNodes === false) {
                throw new \RuntimeException('Invalid XLSX sheet data.');
            }

            foreach ($rowNodes as $rowNode) {
                $cells = [];
                foreach ($rowNode->childNodes as $cell) {
                    if ($cell->nodeType !== XML_ELEMENT_NODE || $cell->localName !== 'c') {
                        continue;
                    }
                    $ref = (string) $cell->getAttribute('r');
                    $letters = preg_replace('/\d+/', '', $ref) ?: '';
                    if ($letters === '') {
                        continue;
                    }
                    $col = self::xlsxColumnIndex($letters);
                    $type = (string) $cell->getAttribute('t');

                    if ($type === 'inlineStr') {
                        $textNodes = $xpath->query('./m:is//m:t', $cell);
                        $value = '';
                        if ($textNodes !== false) {
                            foreach ($textNodes as $tn) { $value .= $tn->textContent; }
                        }
                    } else {
                        $vNodes = $xpath->query('./m:v', $cell);
                        $raw = $vNodes && $vNodes->length ? $vNodes->item(0)->textContent : '';
                        if ($type === 's') {
                            $value = $shared[(int) $raw] ?? '';
                        } elseif ($type === 'b') {
                            $value = $raw === '1' ? 'TRUE' : 'FALSE';
                        } else {
                            $value = $raw;
                        }
                    }
                    $cells[$col] = trim((string) $value);
                }
                if (!$cells) { continue; }
                $max = max(array_keys($cells));
                $row = [];
                for ($i = 0; $i <= $max; $i++) {
                    $row[] = $cells[$i] ?? '';
                }
                if ($skipEmpty && implode('', $row) === '') { continue; }
                $rawRows[] = $row;
                if (count($rawRows) >= 10000) { break; }
            }

            if (!$rawRows) {
                return [[], []];
            }
            $header = array_map(static function ($h) {
                return strtolower(preg_replace('/[^A-Za-z0-9_]+/', '_', (string) $h));
            }, array_shift($rawRows));

            $data = [];
            foreach ($rawRows as $row) {
                $assoc = [];
                foreach ($header as $i => $col) {
                    $assoc[$col] = $row[$i] ?? '';
                }
                $data[] = $assoc;
            }
            return [$header, $data];
        } finally {
            $zip->close();
            @unlink($tmp);
        }
    }

    /** @return array<int,string> */
    private static function xlsxSharedStrings(\ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false || $xml === '') { return []; }

        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$loaded) { return []; }

        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $nodes = $xp->query('//m:si');
        $strings = [];
        if ($nodes === false) { return []; }
        foreach ($nodes as $si) {
            $text = '';
            foreach ($si->getElementsByTagNameNS('http://schemas.openxmlformats.org/spreadsheetml/2006/main', 't') as $t) {
                $text .= $t->textContent;
            }
            $strings[] = $text;
        }
        return $strings;
    }

    private static function xlsxFirstSheetPath(\ZipArchive $zip): ?string
    {
        $fallback = $zip->locateName('xl/worksheets/sheet1.xml');
        $wb = $zip->getFromName('xl/workbook.xml');
        if ($wb === false || $wb === '') {
            return $fallback === false ? null : 'xl/worksheets/sheet1.xml';
        }

        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($wb, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$loaded) {
            return $fallback === false ? null : 'xl/worksheets/sheet1.xml';
        }

        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $targets = [];
        if ($relsXml !== false && $relsXml !== '') {
            $rd = new \DOMDocument();
            $rp = libxml_use_internal_errors(true);
            $rl = $rd->loadXML($relsXml, LIBXML_NONET | LIBXML_COMPACT);
            libxml_clear_errors();
            libxml_use_internal_errors($rp);
            if ($rl) {
                foreach ($rd->getElementsByTagNameNS('http://schemas.openxmlformats.org/package/2006/relationships', 'Relationship') as $rel) {
                    $targets[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
                }
            }
        }

        $xp = new \DOMXPath($doc);
        $xp->registerNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xp->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $sheets = $xp->query('//m:sheets/m:sheet');
        if ($sheets !== false) {
            foreach ($sheets as $sheet) {
                $rid = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                $target = $targets[$rid] ?? '';
                if ($target === '') { continue; }
                $path = ltrim($target, '/');
                if (!str_starts_with($path, 'xl/')) { $path = 'xl/' . $path; }
                if ($zip->locateName($path) !== false) { return $path; }
            }
        }
        return $fallback === false ? null : 'xl/worksheets/sheet1.xml';
    }

    private static function xlsxColumnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $index - 1);
    }

    public static function toCsv(array $rows, array $headers): string
    {
        $out = fopen('php://temp', 'r+');
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return $csv;
    }
}
