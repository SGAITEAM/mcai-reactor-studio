<?php

namespace App\Http\Controllers;

use App\Support\ResearchEvaluation;
use App\Support\ResearchModelSummary;
use Illuminate\View\View;
use Throwable;

class ModelDataController extends Controller
{
    public function __invoke(): View
    {
        try {
            $model = ResearchModelSummary::load();
            $evaluation = ResearchEvaluation::load($model);
        } catch (Throwable $error) {
            report($error);
            $model = null;
            $evaluation = ['ranges' => [], 'splits' => [], 'source' => null, 'available' => false];
        }

        return view('model-data.index', compact('model', 'evaluation'));
    }
}
