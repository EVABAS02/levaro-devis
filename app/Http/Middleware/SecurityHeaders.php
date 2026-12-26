<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité sur toutes les réponses du serveur (API, portail client, factures).
 * Le tableau de bord, lui, est servi par Firebase, qui a ses propres en-têtes (firebase.json).
 */
class SecurityHeaders
{
    /**
     * Les pages du portail et des factures utilisent des scripts et des styles dans la page,
     * les polices de Google Fonts et le logo hébergé chez Cloudinary : la politique les autorise,
     * et rien d'autre. frame-ancestors 'none' interdit d'afficher ces pages dans un cadre d'un autre site.
     */
    private const CONTENT_SECURITY_POLICY = "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src https://fonts.gstatic.com; "
        . "img-src 'self' data: https://res.cloudinary.com; "
        . "connect-src 'self'; "
        . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // PHP annonce sa version exacte dans cet en-tête : inutile de la donner à qui scanne le site.
        $response->headers->remove('X-Powered-By');
        header_remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', self::CONTENT_SECURITY_POLICY);

        // HSTS n'a de sens que sur une connexion HTTPS : le navigateur retient de ne plus jamais utiliser HTTP.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
