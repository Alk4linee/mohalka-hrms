<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Models\Contract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contract = $this->route('contract');

        return $contract ? $this->user()->can('update', $contract) : $this->user()->can('create', Contract::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $isPermanent = $this->input('contract_type') === ContractType::Pkwtt->value;

        return [
            'employee_id' => ['required', Rule::exists('employees', 'id')->whereNull('deleted_at')],
            'contract_number' => ['required', 'string', 'max:50', Rule::unique('contracts', 'contract_number')->ignore($this->route('contract')?->id)],
            'contract_type' => ['required', Rule::enum(ContractType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => [$isPermanent ? 'nullable' : 'required', 'nullable', 'date', 'after:start_date'],
            'status' => ['required', Rule::enum(ContractStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['employee_id' => 'pegawai', 'contract_number' => 'nomor kontrak', 'contract_type' => 'jenis kontrak', 'note' => 'catatan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['end_date.required' => 'Tanggal berakhir wajib diisi untuk kontrak selain PKWTT.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'contract_number' => strtoupper(trim((string) $this->input('contract_number'))),
            'end_date' => $this->input('contract_type') === ContractType::Pkwtt->value ? null : ($this->input('end_date') ?: null),
        ]);
    }
}
