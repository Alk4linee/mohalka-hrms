<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Enums\ContractType;
use App\Http\Requests\ContractRequest;
use App\Models\Contract;
use App\Models\Employee;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Contract::class);

        $search = trim((string) $request->query('q'));

        $contracts = Contract::query()
            ->with('employee.department')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('contract_number', 'like', "%{$search}%")
                ->orWhereHas('employee', fn (Builder $query) => $query->where('full_name', 'like', "%{$search}%"))))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->query('status')))
            ->when($request->filled('type'), fn (Builder $query) => $query->where('contract_type', $request->query('type')))
            ->when($request->query('ending') === '30', fn (Builder $query) => $query->endingWithin(30))
            ->orderByRaw('case when status = ? then 0 else 1 end', [ContractStatus::Active->value])
            ->orderByRaw('end_date is null')
            ->orderBy('end_date')
            ->paginate(10)
            ->withQueryString();

        return view('contracts.index', [
            'contracts' => $contracts,
            'endingSoon' => Contract::with('employee')->endingWithin(30)->orderBy('end_date')->get(),
            'stats' => [
                'active' => Contract::where('status', ContractStatus::Active)->count(),
                'ending' => Contract::endingWithin(30)->count(),
                'ended' => Contract::whereIn('status', [ContractStatus::Ended, ContractStatus::Terminated])->count(),
            ],
            'statuses' => ContractStatus::options(),
            'types' => ContractType::options(),
            'employees' => Employee::orderBy('full_name')->get(['id', 'full_name', 'nip']),
            'nextSequence' => Contract::withTrashed()->count() + 1,
        ]);
    }

    public function store(ContractRequest $request): RedirectResponse
    {
        $contract = DB::transaction(function () use ($request): Contract {
            $contract = Contract::create($request->validated());
            $this->syncEmployee($contract);
            ActivityLogger::log('create', "Menambahkan kontrak {$contract->contract_number} untuk {$contract->employee->full_name}", $contract);

            return $contract;
        });

        return back()->with('success', "Kontrak {$contract->contract_number} berhasil ditambahkan.");
    }

    public function update(ContractRequest $request, Contract $contract): RedirectResponse
    {
        DB::transaction(function () use ($request, $contract): void {
            $contract->update($request->validated());
            $this->syncEmployee($contract);
            ActivityLogger::log('update', "Memperbarui kontrak {$contract->contract_number}", $contract);
        });

        return back()->with('success', "Kontrak {$contract->contract_number} berhasil diperbarui.");
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        Gate::authorize('delete', $contract);

        $contract->delete();
        ActivityLogger::log('delete', "Menghapus kontrak {$contract->contract_number}", $contract);

        return back()->with('success', "Kontrak {$contract->contract_number} berhasil dihapus.");
    }

    /**
     * Satu pegawai hanya punya satu kontrak aktif: kontrak aktif lain otomatis diakhiri,
     * dan jenis kontrak di data pegawai disamakan.
     */
    private function syncEmployee(Contract $contract): void
    {
        if ($contract->status !== ContractStatus::Active) {
            return;
        }

        Contract::query()
            ->where('employee_id', $contract->employee_id)
            ->whereKeyNot($contract->id)
            ->where('status', ContractStatus::Active)
            ->update(['status' => ContractStatus::Ended->value]);

        $contract->employee->update(['contract_type' => $contract->contract_type]);
    }
}
