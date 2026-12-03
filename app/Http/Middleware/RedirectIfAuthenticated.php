<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Guards the sign-in pages (login, register, password reset). Someone already signed in is sent
 * back to the page they came from (or their dashboard), and the pages are never cached, so the
 * browser's Back button can't show a stale sign-in form after signing in.
 */
class RedirectIfAuthenticated
{
    /** Pages that only make sense when signed out; never send a signed-in user back to these. */
    private const GUEST_PATHS = ['login', 'logout', 'register', 'password/*', 'email/*'];

    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'You are already signed in.', 'redirect' => $this->backUrl($request)], 409);
                }

                return redirect()->to($this->backUrl($request));
            }
        }

        $response = $next($request);
        if (method_exists($response, 'header')) {
            $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->header('Pragma', 'no-cache')
                ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }

    /** The previous page in SPD PAY if it's safe to return to, otherwise the dashboard. */
    private function backUrl(Request $request): string
    {
        $home = url(RouteServiceProvider::HOME);
        $previous = $request->hasSession() ? $request->session()->previousUrl() : null;
        $previous = $previous ?: $request->headers->get('referer');
        if (!$previous) {
            return $home;
        }

        $parts = parse_url($previous);
        // Same site only: never redirect to another host (open redirect).
        if (!$parts || empty($parts['host']) || strcasecmp($parts['host'], $request->getHost()) !== 0) {
            return $home;
        }

        $path = trim($parts['path'] ?? '/', '/');
        foreach (self::GUEST_PATHS as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $path)) {
                return $home;
            }
        }
        if ($path === trim($request->path(), '/')) {
            return $home;
        }

        // A form that was open in a pop-up shouldn't come back as a bare page. The rest of the query
        // is kept exactly as it was (re-encoding would turn "filter[status][]" into "filter[status][0]").
        $kept = array_filter(explode('&', $parts['query'] ?? ''), function ($pair) {
            $key = urldecode(explode('=', $pair, 2)[0]);
            return $pair !== '' && !in_array($key, ['modal', 'tour'], true);
        });
        $query = implode('&', $kept);

        return $request->getSchemeAndHttpHost() . '/' . $path . ($query !== '' ? '?' . $query : '')
            . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }
}
