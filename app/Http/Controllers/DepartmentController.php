<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Models\Department;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Department::class);

        $search = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['name', 'code', 'employees_count'], true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $departments = Department::query()
            ->withCount([
                'employees' => fn (Builder $query) => $query->where('is_active', true),
                'positions',
            ])
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->orderBy($sort, $direction)
            ->paginate(9)
            ->withQueryString();

        return view('departments.index', [
            'departments' => $departments,
            'totalEmployees' => (int) Department::withCount(['employees' => fn (Builder $query) => $query->where('is_active', true)])
                ->get()->sum('employees_count'),
        ]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $department = Department::create($request->validated());
        ActivityLogger::log('create', "Menambahkan departemen {$department->name}", $department);

        return redirect()->route('departments.index')->with('success', "Departemen {$department->name} berhasil ditambahkan.");
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $department->update($request->validated());
        ActivityLogger::log('update', "Memperbarui departemen {$department->name}", $department);

        return back()->with('success', "Departemen {$department->name} berhasil diperbarui.");
    }

    public function destroy(Department $department): RedirectResponse
    {
        Gate::authorize('delete', $department);

        if ($department->employees()->exists() || $department->positions()->exists()) {
            return back()->with('error', "Departemen {$department->name} masih memiliki pegawai atau jabatan. Pindahkan atau hapus terlebih dahulu.");
        }

        $department->delete();
        ActivityLogger::log('delete', "Menghapus departemen {$department->name}", $department);

        return back()->with('success', "Departemen {$department->name} berhasil dihapus.");
    }
}
