<?php

namespace App\Http\Controllers;

use App\Services\TaskOverviewBuilder;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TaskOverviewBuilder $overview): View
    {
        return view('dashboard', $overview->build());
    }
}
