<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware('signed')->group(function () {
    Route::get('/portal/{invitation}', [PortalController::class, 'show'])->name('portal.show');
    Route::post('/portal/{invitation}/accept', [PortalController::class, 'accept'])->name('portal.accept');
    Route::post('/portal/{invitation}/decline', [PortalController::class, 'decline'])->name('portal.decline');
});
