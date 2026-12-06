<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;

/**
 * Passe l'administration en français (libellés Backpack, dates).
 *
 * La locale globale de l'application reste inchangée pour ne pas modifier les
 * réponses de l'API.
 */
class LangueAdmin
{
    const LOCALE = 'fr';

    public function handle($request, Closure $next)
    {
        app()->setLocale(self::LOCALE);
        Carbon::setLocale(self::LOCALE);

        return $next($request);
    }
}
