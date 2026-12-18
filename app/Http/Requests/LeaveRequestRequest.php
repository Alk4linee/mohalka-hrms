<?php

namespace App\Http\Requests;

use App\Enums\LeaveType;
use App\Enums\Role;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\LeaveService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LeaveRequest::class);
    }

    public function canChooseEmployee(): bool
    {
        return $this->user()->hasRole(Role::Admin, Role::Hrd);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'employee_id' => [
                Rule::requiredIf($this->canChooseEmployee() && ! $this->user()->employee),
                'nullable',
                Rule::exists('employees', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'leave_type' => ['required', Rule::enum(LeaveType::class)],
            'start_date' => ['required', 'date', $this->canChooseEmployee() ? 'after_or_equal:-30 days' : 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:+1 year'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * Pegawai yang diajukan cutinya.
     */
    public function employee(): ?Employee
    {
        if ($this->canChooseEmployee() && $this->filled('employee_id')) {
            return Employee::find($this->integer('employee_id'));
        }

        return $this->user()->employee;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $employee = $this->employee();
                $service = app(LeaveService::class);
                $start = Carbon::parse($this->input('start_date'));
                $end = Carbon::parse($this->input('end_date'));
                $days = $service->workingDays($start, $end);

                if (! $employee) {
                    $validator->errors()->add('employee_id', 'Akun Anda belum terhubung dengan data pegawai.');

                    return;
                }

                if ($days === 0) {
                    $validator->errors()->add('end_date', 'Rentang tanggal tidak mengandung hari kerja.');
                }

                if ($service->hasOverlap($employee, $start, $end)) {
                    $validator->errors()->add('start_date', 'Sudah ada pengajuan cuti lain pada rentang tanggal ini.');
                }

                if ($this->input('leave_type') === LeaveType::Annual->value) {
                    $quota = (int) config('hrms.annual_leave_quota');
                    $remaining = $quota - $service->annualLeaveTaken($employee, $start->year);

                    if ($days > $remaining) {
                        $validator->errors()->add('end_date', "Sisa cuti tahunan {$remaining} hari, pengajuan ini {$days} hari.");
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['employee_id' => 'pegawai', 'leave_type' => 'jenis cuti', 'start_date' => 'tanggal mulai', 'end_date' => 'tanggal selesai', 'reason' => 'alasan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.'];
    }
}
