<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Arabic is the default UI language; English only when the client
     * explicitly asks for it via Accept-Language.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Our clients send exactly 'ar' or 'en' (the UI language).
        // Anything else (including browser defaults like en-US)
        // falls back to Arabic, the system's primary language.
        $language = strtolower(trim((string) $request->header('Accept-Language', 'ar')));

        App::setLocale($language === 'en' ? 'en' : 'ar');

        return $next($request);
    }
}
