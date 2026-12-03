<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        return redirect()->route(match (true) {
            $user->isApprover() => 'approvals.index',
            $user->isIt() => 'registration.index',
            default => 'requests.index',
        });
    }
}
