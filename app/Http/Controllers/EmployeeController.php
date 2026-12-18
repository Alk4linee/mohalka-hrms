<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\ContractType;
use App\Enums\Education;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Enums\Role;
use App\Http\Requests\EmployeeRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Kolom yang boleh dipakai untuk sorting.
     *
     * @var array<string, string>
     */
    private const SORTABLE = [
        'full_name' => 'employees.full_name',
        'nip' => 'employees.nip',
        'join_date' => 'employees.join_date',
        'department' => 'departments.name',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Employee::class);

        $user = $request->user();
        $search = trim((string) $request->query('q'));
        $sort = array_key_exists((string) $request->query('sort'), self::SORTABLE) ? $request->query('sort') : 'full_name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';
        $managerDepartmentId = $user->hasRole(Role::Manager) ? $user->employee?->department_id : null;

        $employees = Employee::query()
            ->select('employees.*')
            ->join('departments', 'departments.id', '=', 'employees.department_id')
            ->with(['department', 'position'])
            ->when($user->hasRole(Role::Manager), fn (Builder $query) => $query->where('employees.department_id', $managerDepartmentId))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('employees.full_name', 'like', "%{$search}%")
                ->orWhere('employees.nip', 'like', "%{$search}%")
                ->orWhere('employees.email', 'like', "%{$search}%")))
            ->when($request->filled('department') && ! $managerDepartmentId,
                fn (Builder $query) => $query->where('employees.department_id', $request->integer('department')))
            ->when($request->filled('employment_status'),
                fn (Builder $query) => $query->where('employees.employment_status', $request->query('employment_status')))
            ->when($request->query('status') === 'aktif', fn (Builder $query) => $query->where('employees.is_active', true))
            ->when($request->query('status') === 'nonaktif', fn (Builder $query) => $query->where('employees.is_active', false))
            ->orderBy(self::SORTABLE[$sort], $direction)
            ->orderBy('employees.id')
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'employmentStatuses' => EmploymentStatus::options(),
            'isScoped' => $user->hasRole(Role::Manager),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Employee::class);

        return view('employees.create', [
            ...$this->formOptions($request),
            'employee' => new Employee([
                'nip' => $this->nextNip(),
                'join_date' => today(),
                'is_active' => true,
                'employment_status' => EmploymentStatus::Probation,
                'contract_type' => ContractType::Pkwt,
            ]),
        ]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $employee = DB::transaction(function () use ($request, $data): Employee {
            $userId = null;

            if ($data['create_account']) {
                $userId = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => $data['role'],
                    'is_active' => $data['is_active'],
                    'email_verified_at' => now(),
                ])->id;
            }

            $employee = Employee::create([
                ...$this->employeeAttributes($data),
                'user_id' => $userId,
                'photo' => $request->file('photo')?->store('employees', 'public'),
            ]);

            ActivityLogger::log('create', "Menambahkan pegawai {$employee->full_name}", $employee);

            return $employee;
        });

        return redirect()->route('employees.show', $employee)
            ->with('success', "Pegawai {$employee->full_name} berhasil ditambahkan.");
    }

    public function show(Request $request, Employee $employee): View
    {
        Gate::authorize('view', $employee);

        $employee->load(['department', 'position', 'user', 'activeContract']);
        $canViewSalary = $request->user()->can('viewSalary', $employee);

        $attendanceCounts = $employee->attendances()
            ->whereBetween('date', [today()->startOfMonth()->toDateString(), today()->toDateString()])
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('employees.show', [
            'employee' => $employee,
            'attendanceSummary' => collect(AttendanceStatus::cases())->map(fn (AttendanceStatus $status) => [
                'label' => $status->label(),
                'tone' => $status->tone(),
                'count' => (int) ($attendanceCounts[$status->value] ?? 0),
            ]),
            'attendances' => $employee->attendances()->latest('date')->limit(15)->get(),
            'leaveRequests' => $employee->leaveRequests()->with('approver')->latest()->limit(10)->get(),
            'contracts' => $employee->contracts()->latest('start_date')->get(),
            'payrolls' => $canViewSalary ? $employee->payrolls()->latest('period')->limit(6)->get() : collect(),
            'canViewSalary' => $canViewSalary,
        ]);
    }

    public function edit(Request $request, Employee $employee): View
    {
        Gate::authorize('update', $employee);

        return view('employees.edit', [
            ...$this->formOptions($request),
            'employee' => $employee->load('user'),
        ]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->validated();
        $oldPhoto = $employee->photo;

        DB::transaction(function () use ($request, $data, $employee): void {
            $attributes = $this->employeeAttributes($data);

            if ($request->hasFile('photo')) {
                $attributes['photo'] = $request->file('photo')->store('employees', 'public');
            } elseif ($data['remove_photo']) {
                $attributes['photo'] = null;
            }

            if (! $employee->user_id && $data['create_account']) {
                $attributes['user_id'] = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => $data['role'],
                    'is_active' => $data['is_active'],
                    'email_verified_at' => now(),
                ])->id;
            }

            $employee->update($attributes);

            // Samakan nama, email, dan status akun login dengan data pegawai
            $employee->user?->update([
                'name' => $employee->full_name,
                'email' => $employee->email,
                'is_active' => $employee->is_active,
            ]);

            ActivityLogger::log('update', "Memperbarui data pegawai {$employee->full_name}", $employee);
        });

        if ($oldPhoto && $oldPhoto !== $employee->photo) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return redirect()->route('employees.show', $employee)
            ->with('success', "Data {$employee->full_name} berhasil diperbarui.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        Gate::authorize('delete', $employee);

        DB::transaction(function () use ($employee): void {
            $employee->update(['is_active' => false]);
            $employee->user?->update(['is_active' => false]);
            $employee->delete();

            ActivityLogger::log('delete', "Mengarsipkan pegawai {$employee->full_name}", $employee);
        });

        return redirect()->route('employees.index')
            ->with('success', "Pegawai {$employee->full_name} diarsipkan dan akun loginnya dinonaktifkan.");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function employeeAttributes(array $data): array
    {
        return Arr::only($data, [
            'nip', 'full_name', 'gender', 'birth_place', 'birth_date', 'address', 'phone', 'email',
            'department_id', 'position_id', 'join_date', 'employment_status', 'contract_type', 'education', 'is_active',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        $assignableRoles = [Role::Employee, Role::Manager, Role::Hrd];

        if ($request->user()->hasRole(Role::Admin)) {
            $assignableRoles[] = Role::Admin;
        }

        return [
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'positions' => Position::orderBy('name')->get(['id', 'name', 'department_id']),
            'genders' => Gender::options(),
            'employmentStatuses' => EmploymentStatus::options(),
            'contractTypes' => ContractType::options(),
            'educations' => Education::options(),
            'roles' => collect($assignableRoles)->mapWithKeys(fn (Role $role) => [$role->value => $role->label()])->all(),
        ];
    }

    /**
     * NIP berikutnya: MHK + tahun + nomor urut 3 digit, termasuk pegawai yang diarsipkan.
     */
    private function nextNip(): string
    {
        $prefix = 'MHK'.today()->year;
        $last = Employee::withTrashed()->where('nip', 'like', "{$prefix}%")->orderByDesc('nip')->value('nip');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return sprintf('%s%03d', $prefix, $sequence);
    }
}
