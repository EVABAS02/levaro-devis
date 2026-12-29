<?php

use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// Confirmation de l'adresse e-mail : la signature est contrôlée dans le contrôleur (page lisible si le lien a expiré).
Route::get('/email/verify/{user}/{hash}', [EmailVerificationController::class, 'verify'])->name('verification.verify');

Route::middleware('signed')->group(function () {
    Route::get('/portal/{invitation}', [PortalController::class, 'show'])->name('portal.show');
    Route::post('/portal/{invitation}/accept', [PortalController::class, 'accept'])->name('portal.accept');
    Route::get('/facture/{invoice}', [PortalController::class, 'invoice'])->name('invoice.show');
    Route::post('/portal/{invitation}/decline', [PortalController::class, 'decline'])->name('portal.decline');
});
