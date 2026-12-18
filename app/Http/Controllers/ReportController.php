<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Enums\PayrollStatus;
use App\Enums\Role;
use App\Models\Department;
use App\Services\ActivityLogger;
use App\Services\Reports\ExcelExporter;
use App\Services\Reports\PdfExporter;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $types = $this->reports->typesFor($user);
        $type = array_key_exists((string) $request->query('type'), $types) ? $request->query('type') : array_key_first($types);
        $report = $this->reports->build($type, $this->filters($request), $user);

        return view('reports.index', [
            'types' => $types,
            'type' => $type,
            'report' => $report,
            'previewRows' => array_slice($report->rows, 0, 50),
            'filters' => $this->filters($request),
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'canChooseDepartment' => ! $user->hasRole(Role::Manager),
            'statusOptions' => $this->statusOptions($type),
        ]);
    }

    public function export(Request $request, string $type, string $format, ExcelExporter $excel, PdfExporter $pdf): Response
    {
        $user = $request->user();
        abort_unless(array_key_exists($type, $this->reports->typesFor($user)), 403, 'Anda tidak memiliki akses ke laporan ini.');
        abort_unless(in_array($format, ['excel', 'pdf'], true), 404);

        $report = $this->reports->build($type, $this->filters($request), $user);
        $filename = Str::slug($report->title.' '.now()->format('Y-m-d His'));

        ActivityLogger::log('export', "Mengekspor {$report->title} ({$format})");

        if ($format === 'excel') {
            return response()->download($excel->export($report), "{$filename}.xlsx")->deleteFileAfterSend();
        }

        return response($pdf->export($report), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}.pdf\"",
        ]);
    }

    /**
     * @return array{from: Carbon, to: Carbon, department_id: int|null, status: string|null}
     */
    private function filters(Request $request): array
    {
        try {
            $from = $request->filled('from') ? Carbon::parse($request->query('from'))->startOfDay() : today()->startOfMonth();
            $to = $request->filled('to') ? Carbon::parse($request->query('to'))->startOfDay() : today();
        } catch (\Throwable) {
            [$from, $to] = [today()->startOfMonth(), today()];
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from,
            'to' => $to,
            'department_id' => $request->filled('department') ? $request->integer('department') : null,
            'status' => $request->query('status') ?: null,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(string $type): array
    {
        return match ($type) {
            'pegawai' => ['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'],
            'kehadiran' => ['nonaktif' => 'Sertakan pegawai nonaktif'],
            'cuti' => LeaveStatus::options(),
            'penggajian' => PayrollStatus::options(),
            default => [],
        };
    }
}
