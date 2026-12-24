<?php

namespace App\Support;

/**
 * One report as a table, so the screen, the print page and the export all show
 * the same figures.
 */
final readonly class Report
{
    /**
     * @param  array<string, bool>  $columns  Headings; true for number columns.
     * @param  list<list<string|int|null>>  $rows
     * @param  array<string, string|int>  $summary
     */
    public function __construct(
        public array $columns,
        public array $rows,
        public array $summary = [],
    ) {}
}
