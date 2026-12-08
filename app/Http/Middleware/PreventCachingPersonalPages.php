<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Interdit la mise en cache d'une page qui affiche un message ponctuel (« Merci ! ») ou des erreurs de formulaire :
 * le service worker ne doit pas la ressortir plus tard, hors ligne.
 */
class PreventCachingPersonalPages
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasSession() && ($request->session()->has('status') || $request->session()->has('errors') || $request->session()->has('duplicates'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
