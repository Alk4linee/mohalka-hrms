<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['employee_id', 'contract_number', 'contract_type', 'start_date', 'end_date', 'status', 'note'])]
class Contract extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'contract_type' => ContractType::class,
            'status' => ContractStatus::class,
            'start_date' => DateOnly::class,
            'end_date' => DateOnly::class,
        ];
    }

    /**
     * @return BelongsTo<Employee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    /**
     * Kontrak aktif yang berakhir dalam N hari ke depan.
     *
     * @param  Builder<Contract>  $query
     */
    public function scopeEndingWithin(Builder $query, int $days): void
    {
        $query->where('status', ContractStatus::Active)
            ->whereNotNull('end_date')
            ->whereBetween('end_date', [today()->toDateString(), today()->addDays($days)->toDateString()]);
    }
}
