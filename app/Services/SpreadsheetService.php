<?php

namespace App\Services;

use DateTimeInterface;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpreadsheetService
{
    /**
     * Read the first sheet row by row, keyed by line number.
     *
     * @return \Generator<int, list<string>>
     */
    public function read(string $path, string $extension): \Generator
    {
        $reader = strtolower($extension) === 'xlsx' ? new XlsxReader : new CsvReader;
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    yield $line => array_map($this->toText(...), $row->toArray());
                }

                break;
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|float|null>>  $rows
     */
    public function download(string $name, string $format, array $headings, iterable $rows): StreamedResponse
    {
        $isCsv = $format === 'csv';

        return response()->streamDownload(function () use ($isCsv, $headings, $rows): void {
            $writer = $isCsv ? new CsvWriter : new XlsxWriter;
            $writer->openToFile('php://output');
            $writer->addRow($isCsv
                ? Row::fromValues($headings)
                : Row::fromValuesWithStyle($headings, (new Style)->withFontBold(true)));

            foreach ($rows as $row) {
                $writer->addRow(new Row(array_map(fn (string|int|float|null $value): Cell => $this->toCell($value, $isCsv), $row)));
            }

            $writer->close();
        }, "{$name}.{$format}", ['Content-Type' => $isCsv ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Text is never written as a formula, so exported names cannot run code in Excel.
     */
    private function toCell(string|int|float|null $value, bool $isCsv): Cell
    {
        if (is_string($value)) {
            if ($isCsv && preg_match('/^[=+\-@\t\r]/', $value) === 1 && ! is_numeric($value)) {
                $value = "'".$value;
            }

            return new Cell\StringCell($value, null);
        }

        return Cell::fromValue($value);
    }

    private function toText(mixed $value): string
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_bool($value) => $value ? '1' : '0',
            default => trim((string) $value),
        };
    }
}
