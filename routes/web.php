<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SimulationPredictionController;
use App\Http\Controllers\ModelDataController;
use App\Support\ResearchModelSummary;
use App\Support\ResearchV2;

Route::get('/', function (Request $request) {
    if ($request->user()) {
        return redirect()->route('dashboard');
    }

    return view('landing');
});


// Dashboard Rotaları
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/model-data', ModelDataController::class)->name('model-data');
    Route::get('/model-data/shap/{rule}', function (string $rule) {
        abort_unless(config('services.mcai_inference.api_version') === 'v2', 404);
        try {
            $path = ResearchV2::figure($rule);
        } catch (\Throwable $error) {
            abort(404);
        }
        abort_unless($path, 404);
        return response()->file($path, [
            'Content-Type' => 'image/svg+xml',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    })->where('rule', '[a-z_]+')->name('model-data.shap');
    Route::get('/simulation-lab', function () {
        try {
            return view('simulation-lab.index', ['model' => ResearchModelSummary::load()]);
        } catch (\Throwable $error) {
            report($error);
            return view('research.unavailable');
        }
    })->name('simulation-lab');
    Route::post('/simulation-lab/predict', SimulationPredictionController::class)->name('simulation-lab.predict')->middleware('throttle:20,1');
});
// /Dashboard Rotaları

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



require __DIR__.'/auth.php';
