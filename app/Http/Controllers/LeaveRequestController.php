<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Role;
use App\Http\Requests\LeaveRequestRequest;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestDecided;
use App\Notifications\LeaveRequestSubmitted;
use App\Services\ActivityLogger;
use App\Services\LeaveService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function __construct(private LeaveService $leaveService) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', LeaveRequest::class);

        $user = $request->user();
        $search = trim((string) $request->query('q'));

        $scoped = fn () => LeaveRequest::query()
            ->whereHas('employee', fn (Builder $query) => match ($user->role) {
                Role::Employee => $query->where('employees.id', $user->employee?->id ?? 0),
                Role::Manager => $query->where('department_id', $user->employee?->department_id ?? 0),
                default => $query,
            })
            ->when($search !== '', fn (Builder $query) => $query->whereHas('employee', fn (Builder $query) => $query
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('nip', 'like', "%{$search}%")))
            ->when($request->filled('type'), fn (Builder $query) => $query->where('leave_type', $request->query('type')));

        $statusCounts = $scoped()->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $leaveRequests = $scoped()
            ->with(['employee.department', 'approver'])
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->orderByRaw('case when status = ? then 0 else 1 end', [LeaveStatus::Pending->value])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $ownEmployee = $user->employee;
        $quota = (int) config('hrms.annual_leave_quota');

        return view('leave-requests.index', [
            'leaveRequests' => $leaveRequests,
            'statusCounts' => $statusCounts,
            'leaveTypes' => LeaveType::options(),
            'canChooseEmployee' => $user->hasRole(Role::Admin, Role::Hrd),
            'canCreate' => $user->can('create', LeaveRequest::class),
            'employees' => $user->hasRole(Role::Admin, Role::Hrd)
                ? Employee::active()->orderBy('full_name')->get(['id', 'full_name', 'nip'])
                : collect(),
            'ownQuota' => $ownEmployee ? [
                'quota' => $quota,
                'taken' => $taken = $this->leaveService->annualLeaveTaken($ownEmployee, today()->year),
                'remaining' => max(0, $quota - $taken),
            ] : null,
        ]);
    }

    public function store(LeaveRequestRequest $request): RedirectResponse
    {
        $employee = $request->employee();
        $start = Carbon::parse($request->validated('start_date'));
        $end = Carbon::parse($request->validated('end_date'));

        $leaveRequest = DB::transaction(function () use ($request, $employee, $start, $end): LeaveRequest {
            $leaveRequest = $employee->leaveRequests()->create([
                'leave_type' => $request->validated('leave_type'),
                'start_date' => $start,
                'end_date' => $end,
                'days' => $this->leaveService->workingDays($start, $end),
                'reason' => $request->validated('reason'),
                'status' => LeaveStatus::Pending,
            ]);

            ActivityLogger::log('create', "Pengajuan {$leaveRequest->leave_type->label()} {$employee->full_name} ({$leaveRequest->days} hari)", $leaveRequest);

            return $leaveRequest;
        });

        $leaveRequest->load('employee');
        Notification::send($this->approversFor($employee, $request->user()), new LeaveRequestSubmitted($leaveRequest));

        return back()->with('success', "Pengajuan cuti {$leaveRequest->days} hari kerja berhasil dikirim dan menunggu persetujuan.");
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        return $this->decide($request, $leaveRequest, LeaveStatus::Approved);
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        return $this->decide($request, $leaveRequest, LeaveStatus::Rejected);
    }

    public function destroy(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('delete', $leaveRequest);

        $leaveRequest->delete();
        ActivityLogger::log('delete', "Membatalkan pengajuan cuti {$leaveRequest->employee->full_name}");

        return back()->with('success', 'Pengajuan cuti berhasil dibatalkan.');
    }

    private function decide(Request $request, LeaveRequest $leaveRequest, LeaveStatus $status): RedirectResponse
    {
        Gate::authorize('decide', $leaveRequest);

        $note = $request->validate([
            'approval_note' => [$status === LeaveStatus::Rejected ? 'required' : 'nullable', 'string', 'max:255'],
        ], ['approval_note.required' => 'Alasan penolakan wajib diisi.'])['approval_note'] ?? null;

        $this->leaveService->decide($leaveRequest, $request->user(), $status, $note);

        $verb = $status === LeaveStatus::Approved ? 'Menyetujui' : 'Menolak';
        ActivityLogger::log($status === LeaveStatus::Approved ? 'approve' : 'reject',
            "{$verb} {$leaveRequest->leave_type->label()} {$leaveRequest->employee->full_name}", $leaveRequest);

        $leaveRequest->employee->user?->notify(new LeaveRequestDecided($leaveRequest->fresh('employee')));

        return back()->with('success', "Pengajuan cuti {$leaveRequest->employee->full_name} ".($status === LeaveStatus::Approved ? 'disetujui.' : 'ditolak.'));
    }

    /**
     * Penerima notifikasi: semua HRD aktif dan Manager departemen pegawai (kecuali pengaju).
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function approversFor(Employee $employee, User $submitter)
    {
        return User::query()
            ->where('is_active', true)
            ->whereKeyNot($submitter->id)
            ->where(fn (Builder $query) => $query
                ->where('role', Role::Hrd)
                ->orWhere(fn (Builder $query) => $query
                    ->where('role', Role::Manager)
                    ->whereHas('employee', fn (Builder $query) => $query->where('department_id', $employee->department_id))))
            ->get();
    }
}
