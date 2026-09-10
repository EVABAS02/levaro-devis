<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;


Route::get('debug-cloudinary', function () {
    $secret = config('services.cloudinary.api_secret');
    return response()->json([
        'cloud_name' => config('services.cloudinary.cloud_name'),
        'api_key' => config('services.cloudinary.api_key'),
        'api_secret_length' => strlen($secret ?? ''),
        'api_secret_start' => substr($secret ?? '', 0, 4),
        'api_secret_end' => substr($secret ?? '', -4),
    ]);
});

Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', fn (\Illuminate\Http\Request $request) => $request->user());

    Route::apiResource('projects', ProjectController::class);
    Route::apiResource('clients', ClientController::class);

    Route::get('projects/{project}/quotes', [QuoteController::class, 'index']);
    Route::post('projects/{project}/quotes', [QuoteController::class, 'store']);
    Route::get('projects/{project}/quotes/{quote}', [QuoteController::class, 'show']);
    Route::put('projects/{project}/quotes/{quote}', [QuoteController::class, 'update']);

    Route::post('projects/{project}/invitations', [\App\Http\Controllers\Api\InvitationController::class, 'store']);

    Route::post('user/branding', function (\Illuminate\Http\Request $request) {
        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ]);

        $data = ['company_name' => $validated['company_name'] ?? null];

        if ($request->hasFile('logo')) {
            $logoUrl = app(\App\Services\LogoUploader::class)->upload($request->file('logo'), $request->user()->id);
            $data['logo_url'] = $logoUrl;
        }

        $request->user()->update($data);

        return response()->json($request->user());
    });
});
