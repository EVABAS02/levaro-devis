<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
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

        $token = $user->createToken('dashboard')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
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

        $this->deleteExpiredTokens();

        $token = $user->createToken('dashboard')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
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
