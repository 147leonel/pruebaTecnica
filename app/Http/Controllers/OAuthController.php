<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class OAuthController extends Controller
{
    public function googleRedirect(Request $request)
    {
        $state = Str::random(40);
        $request->session()->put('oauth_state', $state);

        $path   = config('session.path', '/');
        $domain = config('session.domain');
        $stateCookie = cookie('oauth_state', $state, 10, $path, $domain, $request->isSecure(), false, false, 'Lax');

        $params = [
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => config('services.google.redirect'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'consent',
        ];

        return redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params))
            ->cookie($stateCookie);
    }

    public function googleCallback(Request $request)
    {
        if (!$this->checkState($request)) {
            return redirect()->route('login')->withErrors(['login' => 'Estado inválido.']);
        }

        $resp = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'code'          => $request->query('code'),
            'grant_type'    => 'authorization_code',
            'redirect_uri'  => config('services.google.redirect'),
        ]);

        if (!$resp->ok()) {
            return redirect()->route('login')->withErrors(['login' => 'No se pudo autenticar con Google.']);
        }

        $accessToken = $resp['access_token'] ?? null;
        if (!$accessToken) {
            return redirect()->route('login')->withErrors(['login' => 'Token inválido de Google.']);
        }

        $me = Http::withToken($accessToken)
            ->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (!$me->ok()) {
            return redirect()->route('login')->withErrors(['login' => 'No se obtuvo el perfil de Google.']);
        }

        $googleId = (string)($me['sub'] ?? '');
        $email    = $me['email'] ?? null;
        $name     = $me['name'] ?? ($email ?? 'Usuario');
        $avatar   = $me['picture'] ?? null;

        return $this->finishLogin($request, 'google', $googleId, $email, $name, $avatar, $accessToken);
    }

    private function finishLogin(
        Request $request,
        string $provider,
        string $providerId,
        ?string $email,
        string $name,
        ?string $avatar,
        ?string $tokenRaw
    ) {
        $link = UserProvider::where('provider', $provider)
            ->where('provider_id', $providerId)
            ->first();

        if ($link) {
            $user = $link->user;
        } else {
            $user = $email ? User::where('email', $email)->first() : null;

            if (!$user) {
                $user = User::create([
                    'user'        => $this->suggestUsername($name, $email),
                    'name'        => $name,
                    'email'       => $email,
                    'password'    => Hash::make(Str::random(32)),
                    'mfa_enabled' => false,
                    'mfa_secret'  => null,
                ]);
            }

            UserProvider::updateOrCreate(
                ['provider' => $provider, 'provider_id' => $providerId],
                [
                    'user_id'        => $user->id,
                    'provider_email' => $email,
                    'avatar'         => $avatar,
                    'token'          => $tokenRaw,
                ]
            );
        }

        $ttl = config('jwt.ttl', 120);
        JWTAuth::factory()->setTTL($ttl);
        $jwt = JWTAuth::fromUser($user);

        $path   = config('session.path', '/');
        $domain = config('session.domain');
        $cookie = cookie('access_token', $jwt, $ttl, $path, $domain, $request->isSecure(), true, false, 'Lax');

        if (!($user->mfa_enabled ?? false)) {
            return redirect()->route('mfa.setup')->cookie($cookie);
        }
        return redirect()->intended('/home')->cookie($cookie);
    }

    private function suggestUsername(?string $name, ?string $email): string
    {
        $base = $name ?: ($email ? explode('@', $email)[0] : 'user');
        $base = Str::slug($base, '') ?: 'user';
        $candidate = $base;
        $i = 1;
        while (User::where('user', $candidate)->exists()) {
            $candidate = $base . ($i++);
        }
        return $candidate;
    }

    private function checkState(Request $request): bool
    {
        $expected = $request->session()->pull('oauth_state');

        if (!$expected) {
            $expected = $request->cookie('oauth_state');
        }

        $actual = (string) $request->query('state', '');

        return $expected && $actual && hash_equals($expected, $actual);
    }
}
