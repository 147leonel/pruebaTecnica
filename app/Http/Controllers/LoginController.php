<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Claims\JwtId;
use Tymon\JWTAuth\Facades\JWTAuth;

class LoginController extends Controller
{
    public function index(Request $request)
    {
        if ($t = $request->cookie('access_token')) {
            try {
                $user = \Tymon\JWTAuth\Facades\JWTAuth::setToken($t)->authenticate();
                if ($user && !($user->mfa_enabled ?? false)) {
                    return redirect()->route('mfa.setup'); // ← empuja al setup
                }
                return redirect('/home');
            } catch (\Throwable $e) {
                // token inválido → borra cookies y muestra login
                $path   = config('session.path', '/');
                $domain = config('session.domain');
                return response()->view('login')
                    ->withCookie(cookie()->forget('access_token', $path, $domain))
                    ->withCookie(cookie()->forget('mfa_token', $path, $domain));
            }
        }

        return view('login');
    }
    public function login(Request $request)
    {
        $data = $request->validate([
            'login'    => 'required|string',
            'password' => 'required|string',
            'remember' => 'nullable|boolean',
        ]);

        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'user';

        $user = \App\Models\User::where($field, $data['login'])->first();
        if (!$user || !\Illuminate\Support\Facades\Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['login' => 'Credenciales inválidas'])->onlyInput('login');
        }

        $ttl = $request->boolean('remember') ? 60 * 24 : config('jwt.ttl', 120);
        \Tymon\JWTAuth\Facades\JWTAuth::factory()->setTTL($ttl);
        $token = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($user);

        $path = config('session.path', '/');
        $domain = config('session.domain');
        $cookie = cookie('access_token', $token, $ttl, $path, $domain, $request->isSecure(), true, false, 'Lax');
        if (!($user->mfa_enabled ?? false)) {
            return redirect()->route('mfa.setup')->cookie($cookie);
        }
        return redirect()->intended('/home')->cookie($cookie);
    }

    public function logout(Request $request)
    {
        try {
            if ($t = JWTAuth::getToken()) {
                JWTAuth::invalidate($t);
            }
        } catch (\Throwable $th) {
        }
        $path = config('session.path', '/');
        $domain = config('session.domain');
        $domain = config('session.domain');

        $forgetAccess = cookie()->forget('access_token', $path, $domain);
        $forgetMfa    = cookie()->forget('mfa_token', $path, $domain);

        return redirect()->route('login')
            ->withCookie(cookie()->forget('access_token', $path, $domain))
            ->withCookie(cookie()->forget('mfa_token', $path, $domain));
    }
}
