<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): View
    {
        $user = $request->user();
        $greeting = $dashboard->greeting();

        if ($user->hasRole(Role::Employee)) {
            return view('dashboard.employee', [
                'greeting' => $greeting,
                ...$dashboard->forEmployee($user),
            ]);
        }

        return view('dashboard.management', [
            'greeting' => $greeting,
            ...$dashboard->forManagement($user),
        ]);
    }
}
