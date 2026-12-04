<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\VotingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly VotingService $votingService)
    {
    }

    /**
     * Display the admin dashboard with actual vote statistics and controls.
     */
    public function index(): View
    {
        return view('admin.dashboard', $this->votingService->getDashboardStats());
    }
}
