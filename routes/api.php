<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DirectInvoiceController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:verification-resend');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', fn(\Illuminate\Http\Request $request) => $request->user());

    // Avant la ressource : sinon « stats » serait lu comme l'identifiant d'un projet.
    Route::get('projects/stats', [ProjectController::class, 'stats']);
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
        Route::get('projects/{project}/quotes/{quote}/invoice/link', [InvoiceController::class, 'link']);
    });

    // Facture directe : client sans téléphone ni e-mail, facture imprimée ou transmise en PDF.
    Route::post('direct-invoices', [DirectInvoiceController::class, 'store'])->middleware('throttle:direct-invoices');
    Route::post('direct-invoices/preview', [DirectInvoiceController::class, 'preview'])->middleware('throttle:invoice-preview');

    Route::post('projects/{project}/invitations', [\App\Http\Controllers\Api\InvitationController::class, 'store'])
        ->middleware('throttle:invitations');

    // Le dessin n'est pas dans /user (trop lourd) : la page « Ma marque » le lit ici.
    Route::get('user/signature', fn(\Illuminate\Http\Request $request) => response()->json([
        'signature' => $request->user()->signature,
    ]));

    Route::post('user/branding', function (\Illuminate\Http\Request $request) {
        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'legal_form' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'tax_id' => ['nullable', 'string', 'max:40'],
            'registration_number' => ['nullable', 'string', 'max:60'],
            'payment_details' => ['nullable', 'string', 'max:500'],
            'signature' => ['nullable', 'string', \App\Support\SignatureImage::rule()],
        ]);

        $data = ['company_name' => $validated['company_name'] ?? null];

        // Les champs d'identité ne sont modifiés que s'ils sont envoyés : un appel qui ne porte que sur le logo ne les efface pas.
        foreach (['legal_form', 'address', 'phone', 'tax_id', 'registration_number', 'payment_details', 'signature'] as $field) {
            if ($request->exists($field)) {
                $data[$field] = $validated[$field] ?? null;
            }
        }

        if ($request->hasFile('logo')) {
            $logoUrl = app(\App\Services\LogoUploader::class)->upload($request->file('logo'), $request->user()->id);
            $data['logo_url'] = $logoUrl;
        }

        $request->user()->update($data);

        return response()->json($request->user());
    });
});

