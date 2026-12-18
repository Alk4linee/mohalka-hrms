<?php

namespace App\Http\Requests;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Attendance::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $present = [AttendanceStatus::Present->value, AttendanceStatus::Late->value];

        return [
            'employee_id' => ['required', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'date' => [
                'required', 'date', 'before_or_equal:today',
                Rule::unique('attendances', 'date')
                    ->where('employee_id', $this->input('employee_id'))
                    ->ignore($this->route('attendance')?->id),
            ],
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'check_in' => [Rule::requiredIf(in_array($this->input('status'), $present, true)), 'nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i', 'after:check_in'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'employee_id' => 'pegawai',
            'date' => 'tanggal',
            'check_in' => 'jam masuk',
            'check_out' => 'jam pulang',
            'note' => 'keterangan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.unique' => 'Pegawai ini sudah memiliki catatan kehadiran pada tanggal tersebut.',
            'check_in.required' => 'Jam masuk wajib diisi untuk status Hadir atau Terlambat.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $absent = ! in_array($this->input('status'), [AttendanceStatus::Present->value, AttendanceStatus::Late->value], true);

        $this->merge([
            'check_in' => $absent ? null : ($this->input('check_in') ?: null),
            'check_out' => $absent ? null : ($this->input('check_out') ?: null),
        ]);
    }
}
