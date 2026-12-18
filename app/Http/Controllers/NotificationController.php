<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Pusat notifikasi: semua notifikasi milik pengguna yang login.
     */
    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'belum-dibaca' ? 'belum-dibaca' : 'semua';

        return view('notifications.index', [
            'filter' => $filter,
            'notifications' => $request->user()->notifications()
                ->when($filter === 'belum-dibaca', fn ($query) => $query->whereNull('read_at'))
                ->paginate(15)
                ->withQueryString(),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Tandai notifikasi sudah dibaca lalu buka halaman terkait.
     */
    public function read(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? route('dashboard');

        // Hanya izinkan tautan internal aplikasi
        return str_starts_with($url, url('/')) ? redirect()->to($url) : redirect()->route('dashboard');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
