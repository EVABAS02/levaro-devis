<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request, EmailVerification $verification)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            // 10 caractères au minimum, avec au moins une lettre et un chiffre.
            'password' => ['required', 'string', 'min:10', 'regex:/\p{L}/u', 'regex:/\d/', 'confirmed'],
        ], [
            'password.min' => 'Le mot de passe doit contenir au moins 10 caractères.',
            'password.regex' => 'Le mot de passe doit contenir au moins une lettre et un chiffre.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Pas de jeton ici : le compte ne sert à rien tant que l'adresse n'est pas confirmée.
        $mailSent = $verification->send($user);

        return response()->json([
            'message' => $mailSent
                ? 'Compte créé. Un e-mail de confirmation vient de vous être envoyé.'
                : "Compte créé, mais l'e-mail de confirmation n'a pas pu être envoyé. Utilisez « Renvoyer l'e-mail ».",
            'email' => $user->email,
        ], 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants incorrects.'],
            ]);
        }

        if (!$user->email_verified_at) {
            return response()->json([
                'message' => "Confirmez votre adresse e-mail avant de vous connecter. Le lien a été envoyé à l'inscription.",
                'needs_verification' => true,
            ], 403);
        }

        $this->deleteExpiredTokens();

        $token = $user->createToken('dashboard')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    /**
     * La réponse est la même que le compte existe ou non, pour ne pas révéler quelles adresses sont inscrites.
     */
    public function resendVerification(Request $request, EmailVerification $verification)
    {
        $validated = $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $validated['email'])->first();

        if ($user && !$user->email_verified_at) {
            $verification->send($user);
        }

        return response()->json([
            'message' => "Si ce compte existe et n'est pas encore confirmé, un e-mail vient de partir.",
        ], 202);
    }

    /**
     * Sanctum refuse déjà un jeton trop ancien, mais ne le supprime pas. Le serveur ne lance pas de
     * tâche planifiée : une connexion par heure au plus fait le nettoyage. Sans cette limite, chaque
     * connexion lancerait une suppression sur toute la table, ce qui devient lourd avec beaucoup d'utilisateurs.
     */
    private function deleteExpiredTokens(): void
    {
        $lifetimeInMinutes = config('sanctum.expiration');

        if ($lifetimeInMinutes && Cache::add('sanctum:purge-expired-tokens', true, now()->addHour())) {
            PersonalAccessToken::where('created_at', '<', now()->subMinutes((int) $lifetimeInMinutes))->delete();
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }
}
