<?php

namespace App\Http\Controllers;

use App\Support\ResearchEvaluation;
use App\Support\ResearchModelSummary;
use App\Support\ResearchV2Evaluation;
use Illuminate\View\View;
use Throwable;

class ModelDataController extends Controller
{
    public function __invoke(): View
    {
        try {
            $model = ResearchModelSummary::load();
            if (isset($model['research_v2'])) {
                $evaluation = ResearchV2Evaluation::load($model);
                return view('model-data.v2', compact('model', 'evaluation'));
            }
            $evaluation = ResearchEvaluation::load($model);
        } catch (Throwable $error) {
            report($error);
            $model = null;
            $evaluation = ['ranges' => [], 'splits' => [], 'source' => null, 'available' => false];
        }

        return view('model-data.index', compact('model', 'evaluation'));
    }
}
