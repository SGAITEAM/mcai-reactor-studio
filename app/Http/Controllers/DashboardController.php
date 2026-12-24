<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use App\Support\ResearchModelSummary;

class DashboardController extends Controller
{
    public function index(): View
    {
        try {
            $model = ResearchModelSummary::load();
        } catch (\Throwable $error) {
            report($error);
            return view('research.unavailable');
        }
        return view(isset($model['research_v2']) ? 'dashboard.v2' : 'dashboard.dashboard', compact('model'));
    }
}
