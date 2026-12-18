<?php
/**
 * Template PDF laporan (view PHP biasa agar sederhana untuk Dompdf).
 *
 * @var \App\Services\Reports\ReportData $report
 */
$navy = '#26345B';
$corporate = '#6979A9';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= e($report->title) ?></title>
    <style>
        @page { margin: 28px 30px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #252D40; }
        .header { border-bottom: 3px solid <?= $navy ?>; padding-bottom: 10px; margin-bottom: 14px; }
        .brand { font-size: 16px; font-weight: bold; color: <?= $navy ?>; }
        .brand-sub { color: <?= $corporate ?>; font-size: 9px; }
        h1 { font-size: 14px; color: <?= $navy ?>; margin: 0 0 2px; }
        .meta { color: <?= $corporate ?>; margin: 0; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: <?= $navy ?>; color: #fff; padding: 6px 5px; text-align: left; font-size: 8.5px; }
        table.data td { padding: 5px; border-bottom: 1px solid #E9EDF7; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #F5F7FC; }
        table.data tr.total td { background: #E9EDF7; font-weight: bold; border-top: 2px solid <?= $navy ?>; }
        table.data th.num, table.data td.num { text-align: right; white-space: nowrap; }
        .summary { margin-top: 14px; width: 45%; border-collapse: collapse; }
        .summary td { padding: 4px 6px; border-bottom: 1px solid #E9EDF7; }
        .summary td.label { color: <?= $corporate ?>; }
        .summary td.value { font-weight: bold; color: <?= $navy ?>; text-align: right; }
        .footer { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8px; color: <?= $corporate ?>; }
        .empty { text-align: center; padding: 20px; color: <?= $corporate ?>; }
    </style>
</head>
<body>
    <div class="footer">
        Mohalka HRMS · Dicetak <?= e(now()->translatedFormat('d F Y H:i')) ?> oleh <?= e($report->generatedBy) ?> · Dokumen internal <?= e($report->companyName) ?>
    </div>

    <div class="header">
        <table width="100%">
            <tr>
                <td>
                    <div class="brand"><?= e(mb_strtoupper($report->companyName)) ?></div>
                    <div class="brand-sub"><?= e($report->companyAddress ?: 'Sistem Manajemen Pegawai · Mohalka HRMS') ?></div>
                </td>
                <td style="text-align: right;">
                    <h1><?= e($report->title) ?></h1>
                    <p class="meta"><?= e($report->period) ?> · <?= e($report->scope) ?></p>
                </td>
            </tr>
        </table>
    </div>

    <table class="data">
        <thead>
            <tr>
                <?php foreach ($report->columns as $index => $column): ?>
                    <th class="<?= $report->isNumeric($index) ? 'num' : '' ?>"><?= e($column['label']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($report->rows === []): ?>
                <tr><td colspan="<?= count($report->columns) ?>" class="empty">Tidak ada data untuk filter yang dipilih.</td></tr>
            <?php endif; ?>
            <?php foreach ($report->rows as $row): ?>
                <tr>
                    <?php foreach (array_values($row) as $index => $value): ?>
                        <td class="<?= $report->isNumeric($index) ? 'num' : '' ?>"><?= e($report->display($index, $value)) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($report->totals !== []): ?>
                <tr class="total">
                    <?php foreach ($report->columns as $index => $column): ?>
                        <td class="<?= $report->isNumeric($index) ? 'num' : '' ?>">
                            <?= $index === 0 ? 'TOTAL' : (array_key_exists($index, $report->totals) ? e($report->display($index, $report->totals[$index])) : '') ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($report->summary !== []): ?>
        <table class="summary">
            <?php foreach ($report->summary as $label => $value): ?>
                <tr>
                    <td class="label"><?= e($label) ?></td>
                    <td class="value"><?= e(is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</body>
</html>
