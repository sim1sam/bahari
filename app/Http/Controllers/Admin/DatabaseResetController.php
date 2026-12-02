<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DatabaseResetController extends Controller
{
    public function index(DatabaseResetService $reset): View
    {
        $counts = $reset->preview();

        return view('admin.database-reset.index', [
            'counts' => $counts,
            'totalRows' => array_sum($counts),
            'preserved' => DatabaseResetService::PRESERVED_TABLES,
        ]);
    }

    public function store(Request $request, DatabaseResetService $reset): RedirectResponse
    {
        $request->validate([
            'confirm_text' => ['required', 'string', 'in:RESET'],
        ], [
            'confirm_text.in' => 'Type RESET (capital letters) to confirm.',
            'confirm_text.required' => 'Type RESET (capital letters) to confirm.',
        ]);

        @set_time_limit(300);

        $result = $reset->reset($request->user());

        return redirect()
            ->route('admin.database-reset.index')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }
}
