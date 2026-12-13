<?php

namespace App\Http\Controllers;

use App\Services\InventorySnapshotService;
use Illuminate\View\View;

/**
 * Menampilkan ringkasan inventaris FadilaMart pada halaman dashboard.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly InventorySnapshotService $snapshotService)
    {
    }

    public function index(): View
    {
        $snapshot = $this->snapshotService->snapshot();

        return view('dashboard.index', compact('snapshot'));
    }
}
