<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;

// Routes publiques (pas besoin d'être connecté)
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// Routes protégées (connexion obligatoire)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', fn (\Illuminate\Http\Request $request) => $request->user());

    Route::apiResource('projects', ProjectController::class);
    Route::apiResource('clients', ClientController::class);

    Route::get('projects/{project}/quotes', [QuoteController::class, 'index']);
    Route::post('projects/{project}/quotes', [QuoteController::class, 'store']);
    Route::get('projects/{project}/quotes/{quote}', [QuoteController::class, 'show']);
    Route::put('projects/{project}/quotes/{quote}', [QuoteController::class, 'update']);
    Route::delete('projects/{project}/quotes/{quote}', [QuoteController::class, 'destroy']);
    Route::post('projects/{project}/invitations', [\App\Http\Controllers\Api\InvitationController::class, 'store']);

    Route::put('user/branding', function (\Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'company_name' => ['nullable', 'string', 'max:255'],
        'logo_url' => ['nullable', 'url', 'max:500'],
    ]);

    $request->user()->update($validated);

    return response()->json($request->user());
});
});
