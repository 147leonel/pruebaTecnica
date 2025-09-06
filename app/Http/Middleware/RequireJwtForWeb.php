<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireJwtForWeb
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('access_token');
        if (!$token) {
            return redirect()->route('login');
        }

        try {
            $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
        } catch (\Throwable $e) {
            $path   = config('session.path', '/');
            $domain = config('session.domain');
            return redirect()->route('login')
                ->withCookie(cookie()->forget('access_token', $path, $domain))
                ->withCookie(cookie()->forget('mfa_token', $path, $domain));
        }
        $request->attributes->set('auth_user', $user);
        $request->setUserResolver(fn() => $user);
        return $next($request);
    }
}
