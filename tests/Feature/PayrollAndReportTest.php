<?php

use App\Enums\PayrollStatus;
use App\Models\Employee;
use App\Models\Payroll;

it('HRD bisa membuat draft gaji bulan depan untuk semua pegawai aktif', function () {
    $nextMonth = today()->startOfMonth()->addMonth();

    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->post(route('payrolls.generate'), ['period' => $nextMonth->format('Y-m')])
        ->assertSessionHas('success');

    $expected = Employee::active()->where('join_date', '<=', $nextMonth->copy()->endOfMonth()->toDateString())->count();
    $created = Payroll::whereDate('period', $nextMonth->toDateString())->get();

    expect($created)->toHaveCount($expected)
        ->and($created->every(fn (Payroll $payroll) => $payroll->status === PayrollStatus::Draft))->toBeTrue()
        ->and($created->every(fn (Payroll $payroll) => (float) $payroll->total === (float) $payroll->basic_salary + (float) $payroll->allowance - (float) $payroll->deduction))->toBeTrue();
});

it('pegawai tidak bisa membuat data gaji', function () {
    $this->actingAs(userByEmail('pegawai@mohalka.test'))
        ->post(route('payrolls.generate'), ['period' => today()->format('Y-m')])
        ->assertForbidden();
});

it('mengekspor laporan ke Excel', function () {
    $response = $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->get(route('reports.export', ['type' => 'pegawai', 'format' => 'excel']));

    $response->assertOk()->assertDownload();
    expect($response->headers->get('content-disposition'))->toContain('.xlsx');
});

it('mengekspor laporan penggajian ke PDF', function () {
    $response = $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->get(route('reports.export', ['type' => 'penggajian', 'format' => 'pdf']));

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('melarang manager mengekspor laporan penggajian', function () {
    $this->actingAs(userByEmail('manager@mohalka.test'))
        ->get(route('reports.export', ['type' => 'penggajian', 'format' => 'pdf']))
        ->assertForbidden();
});

it('menampilkan setiap jenis laporan', function (string $type) {
    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->get(route('reports.index', ['type' => $type]))
        ->assertOk();
})->with(['pegawai', 'departemen', 'kehadiran', 'cuti', 'penggajian']);
