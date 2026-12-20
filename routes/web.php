<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SimulationPredictionController;
use App\Http\Controllers\ModelDataController;
use App\Support\ResearchModelSummary;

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
    Route::get('/simulation-lab', fn () => view('simulation-lab.index', ['model' => ResearchModelSummary::load()]))->name('simulation-lab');
    Route::post('/simulation-lab/predict', SimulationPredictionController::class)->name('simulation-lab.predict')->middleware('throttle:20,1');
});
// /Dashboard Rotaları

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});



require __DIR__.'/auth.php';
