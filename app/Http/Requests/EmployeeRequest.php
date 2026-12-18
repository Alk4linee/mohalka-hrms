<?php

namespace App\Http\Requests;

use App\Enums\ContractType;
use App\Enums\Education;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Enums\Role;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class EmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee
            ? $this->user()->can('update', $employee)
            : $this->user()->can('create', Employee::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Employee|null $employee */
        $employee = $this->route('employee');
        $creatingAccount = ! $employee?->user_id && $this->boolean('create_account');

        return [
            'nip' => ['required', 'string', 'max:20', 'alpha_num', Rule::unique('employees', 'nip')->ignore($employee?->id)],
            'full_name' => ['required', 'string', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['boolean'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:-15 years'],
            'address' => ['required', 'string', 'max:500'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email' => [
                'required', 'email', 'max:150',
                Rule::unique('employees', 'email')->ignore($employee?->id),
                Rule::unique('users', 'email')->ignore($employee?->user_id),
            ],
            'department_id' => ['required', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'position_id' => [
                'required',
                Rule::exists('positions', 'id')->whereNull('deleted_at')->where('department_id', $this->input('department_id')),
            ],
            'join_date' => ['required', 'date', 'before_or_equal:today'],
            'employment_status' => ['required', Rule::enum(EmploymentStatus::class)],
            'contract_type' => ['required', Rule::enum(ContractType::class)],
            'education' => ['required', Rule::enum(Education::class)],
            'is_active' => ['boolean'],
            'create_account' => ['boolean'],
            'role' => [Rule::requiredIf($creatingAccount), 'nullable', Rule::in($this->assignableRoles())],
            'password' => [Rule::requiredIf($creatingAccount), 'nullable', Password::min(8)],
        ];
    }

    /**
     * Role yang boleh diberikan: HRD tidak bisa membuat Administrator.
     *
     * @return array<int, string>
     */
    public function assignableRoles(): array
    {
        $roles = [Role::Employee, Role::Manager, Role::Hrd];

        if ($this->user()->hasRole(Role::Admin)) {
            $roles[] = Role::Admin;
        }

        return array_map(fn (Role $role): string => $role->value, $roles);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('employment_status') === EmploymentStatus::Permanent->value
                    && $this->input('contract_type') !== ContractType::Pkwtt->value) {
                    $validator->errors()->add('contract_type', 'Pegawai tetap harus menggunakan kontrak PKWTT.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'birth_date.before' => 'Usia pegawai minimal 15 tahun.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, atau - (8–20 karakter).',
            'position_id.exists' => 'Jabatan yang dipilih tidak termasuk dalam departemen tersebut.',
            'email.unique' => 'Email ini sudah dipakai pegawai atau akun lain.',
            'nip.unique' => 'NIP ini sudah terdaftar.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nip' => strtoupper((string) $this->input('nip')),
            'is_active' => $this->boolean('is_active'),
            'create_account' => $this->boolean('create_account'),
            'remove_photo' => $this->boolean('remove_photo'),
        ]);
    }
}
