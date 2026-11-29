<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class CsvReader
{
    public const MAX_ROWS = 500;

    /**
     * Read an uploaded CSV into associative rows keyed by the header line.
     *
     * @param  string[]  $requiredColumns
     * @return array<int, array<string, string>> keyed by spreadsheet row number (header is row 1)
     */
    public function read(UploadedFile $file, array $requiredColumns, string $field = 'file'): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages([$field => 'The file could not be read.']);
        }

        $header = fgetcsv($handle, null, ',', '"', '\\');

        if (! $header) {
            fclose($handle);
            throw ValidationException::withMessages([$field => 'The file is empty.']);
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $missing = array_diff($requiredColumns, $header);

        if ($missing) {
            fclose($handle);
            throw ValidationException::withMessages([
                $field => 'Missing column(s): '.implode(', ', $missing).'. Download the template and keep its header row.',
            ]);
        }

        $rows = [];
        $line = 1;

        while (($data = fgetcsv($handle, null, ',', '"', '\\')) !== false) {
            $line++;

            if ($data === [null] || trim(implode('', array_map('strval', $data))) === '') {
                continue; // blank line
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                throw ValidationException::withMessages([
                    $field => 'The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.',
                ]);
            }

            $row = [];
            foreach ($header as $i => $column) {
                $row[$column] = trim((string) ($data[$i] ?? ''));
            }
            $rows[$line] = $row;
        }

        fclose($handle);

        if (! $rows) {
            throw ValidationException::withMessages([$field => 'The file has a header but no data rows.']);
        }

        return $rows;
    }
}
