<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Cinq essais par minute pour un même email depuis une même adresse IP,
        // et un plafond par IP pour empêcher d'essayer beaucoup d'emails différents.
        RateLimiter::for('login', fn(Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);

        // Chaque invitation envoie un vrai email depuis le compte Brevo de Levaro :
        // on plafonne par utilisateur pour que le service ne serve pas à envoyer du spam.
        RateLimiter::for('invitations', fn(Request $request) => [
            Limit::perHour(20)->by('user:' . $request->user()?->id),
            Limit::perDay(60)->by('user:' . $request->user()?->id),
        ]);

        // Un renvoi de facture part vers un tiers : même logique que les invitations.
        RateLimiter::for('invoice-resend', fn(Request $request) => [
            Limit::perHour(10)->by('user:' . $request->user()?->id),
            Limit::perDay(30)->by('user:' . $request->user()?->id),
        ]);

        // Une facture directe crée un client, un projet et une facture : on plafonne par utilisateur.
        RateLimiter::for('direct-invoices', fn(Request $request) => [
            Limit::perMinute(10)->by('user:' . $request->user()?->id),
            Limit::perDay(300)->by('user:' . $request->user()?->id),
        ]);

        // L'aperçu est demandé après chaque pause de frappe, sans rien enregistrer.
        RateLimiter::for('invoice-preview', fn(Request $request) => Limit::perMinute(120)->by('user:' . $request->user()?->id));

        // Chaque renvoi est un vrai e-mail Brevo : plafond par adresse demandée et par IP.
        RateLimiter::for('verification-resend', fn(Request $request) => [
            Limit::perHour(5)->by(strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perHour(20)->by($request->ip()),
        ]);

        RateLimiter::for('register', fn(Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
