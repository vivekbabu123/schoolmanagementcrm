<?php

declare(strict_types=1);

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

// Streams rows as a CSV that opens cleanly in Excel.
class CsvExport
{
    /**
     * @param  string                 $filename  e.g. "fee_defaulters_2026-11-12.csv"
     * @param  array<int, string>     $headings
     * @param  iterable<array<mixed>> $rows
     */
    public static function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM: without it Excel reads the file as ANSI and garbles
            // the ₹ sign and Hindi/regional-language names.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, $headings);

            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'safe'], $row));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // A cell starting with = + - @ is run as a formula by Excel ("CSV
    // injection" - e.g. a student named "=HYPERLINK(...)"). Prefixing an
    // apostrophe makes Excel treat it as plain text. Plain numbers (incl.
    // negatives) are left alone so they stay numeric.
    private static function safe(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}
