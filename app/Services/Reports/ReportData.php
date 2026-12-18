<?php

namespace App\Services\Reports;

/**
 * Data laporan yang siap ditampilkan atau diekspor.
 */
class ReportData
{
    public string $scope = '';

    public string $generatedBy = '';

    public string $companyName = 'Mohalka Company';

    public string $companyAddress = '';

    /**
     * @param  array<int, array{label: string, type: string, width: int}>  $columns  type: text|number|date|money|percent
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<string, int|float|string>  $summary
     * @param  array<int, float|int>  $totals  [indeks kolom => nilai] untuk baris total
     */
    public function __construct(
        public string $title,
        public string $period,
        public array $columns,
        public array $rows,
        public array $summary = [],
        public array $totals = [],
    ) {}

    /**
     * Format nilai sel untuk tampilan layar/PDF.
     */
    public function display(int $columnIndex, mixed $value): string
    {
        return match ($this->columns[$columnIndex]['type'] ?? 'text') {
            'money' => 'Rp '.number_format((float) $value, 0, ',', '.'),
            'percent' => number_format((float) $value, 1, ',', '.').'%',
            'number' => number_format((float) $value, 0, ',', '.'),
            default => (string) $value,
        };
    }

    public function isNumeric(int $columnIndex): bool
    {
        return in_array($this->columns[$columnIndex]['type'] ?? 'text', ['number', 'money', 'percent'], true);
    }
}
