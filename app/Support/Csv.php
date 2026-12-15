<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /** @param iterable<array> $rows */
    public static function download(string $name, array $head, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel reads ₹ and Indian scripts correctly
            fputcsv($out, $head, ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(static::safe(...), $row), ',', '"', '');
            }
            fclose($out);
        }, $name.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A cell starting with = + - or @ would run as a formula in Excel; customers type some of this text. */
    private static function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! is_numeric($value) ? "'".$value : $value;
    }

    /** Rows of an uploaded sheet keyed by its (lower case) headings. */
    public static function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $head = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), fgetcsv($handle, null, ',', '"', '') ?: []);
        $rows = [];
        while (($line = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if (array_filter($line, fn ($v) => trim((string) $v) !== '')) {
                $rows[] = array_combine($head, array_slice(array_pad(array_map(fn ($v) => preg_replace("/^'(?=[=+\-@])/", '', trim((string) $v)), $line), count($head), ''), 0, count($head)));
            }
        }
        fclose($handle);

        return $rows;
    }
}
