<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    /**
     * Jejak aktivitas sistem (khusus Administrator).
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($search !== '', fn (Builder $query) => $query->where('description', 'like', "%{$search}%"))
            ->when($request->filled('user'), fn (Builder $query) => $query->where('user_id', $request->integer('user')))
            ->when($request->filled('action'), fn (Builder $query) => $query->where('action', $request->query('action')))
            ->when($request->filled('date'), fn (Builder $query) => $query->whereDate('created_at', $request->query('date')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('activity-logs.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'actions' => [
                'login' => 'Masuk', 'logout' => 'Keluar', 'create' => 'Tambah', 'update' => 'Ubah',
                'delete' => 'Hapus', 'approve' => 'Setujui', 'reject' => 'Tolak', 'export' => 'Ekspor',
            ],
        ]);
    }
}
