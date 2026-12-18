<?php

namespace App\Http\Controllers;

use App\Enums\PositionLevel;
use App\Http\Requests\PositionRequest;
use App\Models\Department;
use App\Models\Position;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Position::class);

        $search = trim((string) $request->query('q'));
        $sort = in_array($request->query('sort'), ['name', 'level', 'employees_count'], true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $positions = Position::query()
            ->with('department')
            ->withCount(['employees' => fn (Builder $query) => $query->where('is_active', true)])
            ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
            ->when($request->filled('department'), fn (Builder $query) => $query->where('department_id', $request->integer('department')))
            ->when($request->filled('level'), fn (Builder $query) => $query->where('level', $request->query('level')))
            ->orderBy($sort, $direction)
            ->paginate(10)
            ->withQueryString();

        return view('positions.index', [
            'positions' => $positions,
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'levels' => PositionLevel::options(),
        ]);
    }

    public function store(PositionRequest $request): RedirectResponse
    {
        $position = Position::create($request->validated());
        ActivityLogger::log('create', "Menambahkan jabatan {$position->name}", $position);

        return redirect()->route('positions.index')->with('success', "Jabatan {$position->name} berhasil ditambahkan.");
    }

    public function update(PositionRequest $request, Position $position): RedirectResponse
    {
        $position->update($request->validated());
        ActivityLogger::log('update', "Memperbarui jabatan {$position->name}", $position);

        return back()->with('success', "Jabatan {$position->name} berhasil diperbarui.");
    }

    public function destroy(Position $position): RedirectResponse
    {
        Gate::authorize('delete', $position);

        if ($position->employees()->exists()) {
            return back()->with('error', "Jabatan {$position->name} masih dipegang pegawai. Pindahkan pegawai terlebih dahulu.");
        }

        $position->delete();
        ActivityLogger::log('delete', "Menghapus jabatan {$position->name}", $position);

        return back()->with('success', "Jabatan {$position->name} berhasil dihapus.");
    }
}
