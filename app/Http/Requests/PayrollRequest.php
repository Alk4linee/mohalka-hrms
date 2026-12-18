<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payroll'));
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'basic_salary' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'allowance' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'deduction' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['basic_salary' => 'gaji pokok', 'allowance' => 'tunjangan', 'deduction' => 'potongan', 'note' => 'catatan'];
    }

    protected function prepareForValidation(): void
    {
        // Terima input "8.000.000" atau "8000000"
        foreach (['basic_salary', 'allowance', 'deduction'] as $field) {
            $this->merge([$field => preg_replace('/[^0-9]/', '', (string) $this->input($field))]);
        }
    }
}
