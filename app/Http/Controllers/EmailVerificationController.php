<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function verify(Request $request, User $user, string $hash)
    {
        // La signature est vérifiée ici et non par le middleware « signed », pour afficher une page lisible
        // plutôt qu'une erreur brute quand le lien a expiré.
        if (! $request->hasValidSignature() || ! hash_equals(sha1($user->email), $hash)) {
            return response()->view('portal.closed', [
                'message' => "Ce lien a expiré ou n'est pas valide. Connectez-vous pour recevoir un nouvel e-mail de confirmation.",
            ], 403);
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return view('auth.email-verified', [
            'loginUrl' => rtrim(config('app.dashboard_url'), '/') . '/login.html',
        ]);
    }
}
