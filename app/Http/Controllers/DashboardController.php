<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use App\Support\ResearchModelSummary;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard.dashboard', ['model' => ResearchModelSummary::load()]);
    }
}
