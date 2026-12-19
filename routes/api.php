<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', fn(\Illuminate\Http\Request $request) => $request->user());

    Route::apiResource('projects', ProjectController::class);
    Route::apiResource('clients', ClientController::class);

    // scopeBindings: {quote} est cherché parmi les devis de {project}, sinon 404.
    // Sans cela, un devis d'un autre utilisateur passait avec son propre projet.
    Route::scopeBindings()->group(function () {
        Route::get('projects/{project}/quotes', [QuoteController::class, 'index']);
        Route::post('projects/{project}/quotes', [QuoteController::class, 'store']);
        Route::get('projects/{project}/quotes/{quote}', [QuoteController::class, 'show']);
        Route::put('projects/{project}/quotes/{quote}', [QuoteController::class, 'update']);
        Route::post('projects/{project}/quotes/{quote}/invoice/resend', [InvoiceController::class, 'resend'])
            ->middleware('throttle:invoice-resend');
    });

    Route::post('projects/{project}/invitations', [\App\Http\Controllers\Api\InvitationController::class, 'store'])
        ->middleware('throttle:invitations');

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
