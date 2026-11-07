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
