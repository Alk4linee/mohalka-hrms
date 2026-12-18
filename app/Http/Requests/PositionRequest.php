<?php

namespace App\Http\Requests;

use App\Enums\PositionLevel;
use App\Models\Position;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $position = $this->route('position');

        return $position
            ? $this->user()->can('update', $position)
            : $this->user()->can('create', Position::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'name' => [
                'required', 'string', 'max:100',
                Rule::unique('positions', 'name')
                    ->where('department_id', $this->input('department_id'))
                    ->ignore($this->route('position')?->id),
            ],
            'level' => ['required', Rule::enum(PositionLevel::class)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => 'nama jabatan', 'description' => 'deskripsi pekerjaan'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.unique' => 'Jabatan dengan nama ini sudah ada di departemen tersebut.'];
    }
}
