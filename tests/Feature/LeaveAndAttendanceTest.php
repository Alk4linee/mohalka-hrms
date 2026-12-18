<?php

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Notifications\LeaveRequestDecided;
use App\Notifications\LeaveRequestSubmitted;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

function futureMonday(): Carbon
{
    // Jauh dari data cuti demo agar tidak bentrok
    return today()->addDays(60)->next(Carbon::MONDAY);
}

it('pegawai bisa mengajukan cuti dan approver mendapat notifikasi', function () {
    Notification::fake();
    $start = futureMonday();

    $this->actingAs(userByEmail('pegawai@mohalka.test'))
        ->post(route('leave-requests.store'), [
            'leave_type' => 'penting',
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(1)->toDateString(),
            'reason' => 'Mengurus dokumen keluarga di luar kota.',
        ])
        ->assertSessionHasNoErrors();

    $leave = LeaveRequest::latest('id')->first();
    expect($leave->status)->toBe(LeaveStatus::Pending)->and($leave->days)->toBe(2);

    Notification::assertSentTo(userByEmail('manager@mohalka.test'), LeaveRequestSubmitted::class);
    Notification::assertSentTo(userByEmail('hrd@mohalka.test'), LeaveRequestSubmitted::class);
});

it('menolak pengajuan cuti yang bentrok', function () {
    $start = futureMonday();
    $payload = [
        'leave_type' => 'penting',
        'start_date' => $start->toDateString(),
        'end_date' => $start->copy()->addDays(2)->toDateString(),
        'reason' => 'Keperluan keluarga yang mendesak.',
    ];
    $pegawai = userByEmail('pegawai@mohalka.test');

    $this->actingAs($pegawai)->post(route('leave-requests.store'), $payload)->assertSessionHasNoErrors();
    $this->actingAs($pegawai)->post(route('leave-requests.store'), $payload)->assertSessionHasErrors('start_date');
});

it('manager bisa menyetujui cuti di departemennya', function () {
    Notification::fake();
    $leave = LeaveRequest::where('status', LeaveStatus::Pending)
        ->whereHas('employee', fn ($query) => $query->where('email', 'pegawai@mohalka.test'))
        ->firstOrFail();

    $this->actingAs(userByEmail('manager@mohalka.test'))
        ->patch(route('leave-requests.approve', $leave))
        ->assertSessionHas('success');

    expect($leave->fresh()->status)->toBe(LeaveStatus::Approved);
    Notification::assertSentTo(userByEmail('pegawai@mohalka.test'), LeaveRequestDecided::class);
});

it('melarang manager memutuskan cuti departemen lain', function () {
    $leave = LeaveRequest::where('status', LeaveStatus::Pending)
        ->whereHas('employee', fn ($query) => $query->where('email', 'andi.saputra@mohalka.test'))
        ->firstOrFail();

    $this->actingAs(userByEmail('manager@mohalka.test'))
        ->patch(route('leave-requests.approve', $leave))
        ->assertForbidden();
});

it('mewajibkan alasan saat menolak cuti', function () {
    $leave = LeaveRequest::where('status', LeaveStatus::Pending)->firstOrFail();

    $this->actingAs(userByEmail('hrd@mohalka.test'))
        ->patch(route('leave-requests.reject', $leave), ['approval_note' => ''])
        ->assertSessionHasErrors('approval_note');

    expect($leave->fresh()->status)->toBe(LeaveStatus::Pending);
});

it('mencatat absen masuk terlambat dan absen pulang', function () {
    // Hitung tanggal sekali saja: setelah travelTo, today() ikut bergeser
    $workday = futureMonday();
    $this->travelTo($workday->copy()->setTime(9, 15));
    $pegawai = userByEmail('pegawai@mohalka.test');

    $this->actingAs($pegawai)->post(route('attendances.clock-in'))->assertSessionHas('success');
    $attendance = Attendance::where('employee_id', $pegawai->employee->id)->whereDate('date', today()->toDateString())->firstOrFail();
    expect($attendance->status)->toBe(AttendanceStatus::Late);

    $this->travelTo($workday->copy()->setTime(17, 5));
    $this->actingAs($pegawai)->post(route('attendances.clock-out'))->assertSessionHas('success');
    expect($attendance->fresh()->check_out)->not->toBeNull();

    $this->actingAs($pegawai)->post(route('attendances.clock-in'))->assertSessionHas('error');
});
