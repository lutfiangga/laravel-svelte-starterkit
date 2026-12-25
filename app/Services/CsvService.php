<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use SplFileObject;
use SplTempFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvService
{
    /** Excel with Indonesian settings splits columns on ";", not on ",". */
    private const string DELIMITER = ';';

    private const string BOM = "\xEF\xBB\xBF";

    private const int MAX_ROWS = 1000;

    /**
     * @param  array<string, string>  $columns  Field => heading.
     * @param  iterable<array<string, mixed>>  $rows
     */
    public function download(string $name, array $columns, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows): void {
            $output = new SplFileObject('php://output', 'w');
            $output->fwrite(self::BOM);
            $output->fputcsv(array_values($columns), self::DELIMITER, escape: '');

            foreach ($rows as $row) {
                $output->fputcsv(array_map(fn (string $field): string => $this->escapeFormula($row[$field] ?? null), array_keys($columns)), self::DELIMITER, escape: '');
            }
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, string>  $columns  Field => heading.
     * @return array<int, array<string, string|null>> Keyed by the line number people see in their spreadsheet.
     */
    public function read(UploadedFile $file, array $columns): array
    {
        $content = $file->getContent();
        $content = str_starts_with($content, self::BOM) ? substr($content, 3) : $content;

        // Older Excel versions save Windows-1252.
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $stream = new SplTempFileObject;
        $stream->fwrite($content);
        $stream->rewind();

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
        $headings = array_map(fn (?string $heading): string => mb_strtolower(trim((string) $heading)), $stream->fgetcsv($delimiter, escape: '') ?: []);

        $positions = array_map(fn (string $heading): int|false => array_search(mb_strtolower($heading), $headings, true), $columns);
        $missing = array_intersect_key($columns, array_filter($positions, fn (int|false $position): bool => $position === false));

        if ($missing !== []) {
            $this->fail('Kolom ini tidak ada di file: '.implode(', ', $missing).'. Pakai contoh file supaya judulnya sama.');
        }

        $rows = [];

        for ($line = 2; ! $stream->eof() && ($cells = $stream->fgetcsv($delimiter, escape: '')) !== false; $line++) {
            $row = array_map(fn (int|false $position): ?string => $this->clean($cells[(int) $position] ?? null), $positions);

            if (array_filter($row, fn (?string $value): bool => $value !== null) !== []) {
                $rows[$line] = $row;
            }

            if (count($rows) > self::MAX_ROWS) {
                $this->fail('Maksimal '.self::MAX_ROWS.' baris per file. Bagi filenya menjadi beberapa bagian.');
            }
        }

        return $rows !== [] ? $rows : $this->fail('File ini belum berisi data.');
    }

    /**
     * A cell that starts like a formula would run when the file is opened in a spreadsheet.
     */
    private function escapeFormula(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        return ! is_numeric($text) && preg_match('/^[=+\-@\t\r]/', $text) ? "'{$text}" : $text;
    }

    private function clean(?string $value): ?string
    {
        $text = trim((string) $value);

        return preg_match("/^'[=+\-@]/", $text) ? substr($text, 1) : ($text === '' ? null : $text);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
