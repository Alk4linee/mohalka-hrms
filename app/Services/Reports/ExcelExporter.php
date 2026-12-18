<?php

namespace App\Services\Reports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis ReportData ke file .xlsx menggunakan OpenSpout.
 */
class ExcelExporter
{
    /**
     * @return string Lokasi file sementara yang siap diunduh
     */
    public function export(ReportData $report): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mohalka_').'.xlsx';

        $options = new Options(properties: new Properties(
            title: $report->title,
            application: 'Mohalka HRMS',
            creator: $report->generatedBy ?: 'Mohalka HRMS',
            lastModifiedBy: 'Mohalka HRMS',
        ));
        foreach ($report->columns as $index => $column) {
            $options->setColumnWidth((float) $column['width'], $index + 1);
        }

        $writer = new Writer($options);
        $writer->openToFile($path);

        $titleStyle = new Style(fontBold: true, fontSize: 14, fontColor: '26345B');
        $metaStyle = new Style(fontColor: '6979A9');
        $headerStyle = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: '26345B', shouldWrapText: true);
        $totalStyle = new Style(fontBold: true, backgroundColor: 'E9EDF7', format: '#,##0');

        $writer->addRow(Row::fromValuesWithStyle([$report->companyName.' — '.$report->title], $titleStyle));
        $writer->addRow(Row::fromValuesWithStyle([$report->period.' · '.$report->scope], $metaStyle));
        $writer->addRow(Row::fromValuesWithStyle(['Dicetak '.now()->translatedFormat('d F Y H:i').' oleh '.$report->generatedBy], $metaStyle));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValuesWithStyle(array_column($report->columns, 'label'), $headerStyle));

        $columnStyles = [];
        foreach ($report->columns as $index => $column) {
            $columnStyles[$index] = match ($column['type']) {
                'money' => new Style(format: '#,##0'),
                'percent' => new Style(format: '0.0'),
                default => new Style,
            };
        }

        foreach ($report->rows as $row) {
            $writer->addRow(Row::fromValuesWithStyles(array_values($row), $columnStyles));
        }

        if ($report->totals !== []) {
            $totalRow = array_fill(0, count($report->columns), '');
            $totalRow[0] = 'TOTAL';
            foreach ($report->totals as $index => $value) {
                $totalRow[$index] = $value;
            }
            $writer->addRow(Row::fromValuesWithStyle($totalRow, $totalStyle));
        }

        $writer->addRow(Row::fromValues([]));
        foreach ($report->summary as $label => $value) {
            $writer->addRow(Row::fromValues([$label, $value]));
        }

        $writer->close();

        return $path;
    }
}
