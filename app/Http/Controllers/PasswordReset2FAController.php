<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\BackupCode;
use App\Support\PasswordRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class PasswordReset2FAController extends Controller
{
    public function forgotForm(Request $request)
    {
        return view('auth.forgot');
    }

    public function forgotSubmit(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
        ]);

        $user = User::where('email', $data['identifier'])
            ->orWhere('user', $data['identifier'])
            ->first();

        if (!$user) {
            return back()->with('status', 'Si el usuario existe, podrás continuar.');
        }

        $request->session()->put('pr2fa_user_id', $user->id);
        $request->session()->put('pr2fa_expires', now()->addMinutes(10)->timestamp);
        $request->session()->regenerate();

        return redirect()->route('password.2fa');
    }

    public function challengeForm(Request $request)
    {
        if (!$this->pendingUser($request)) {
            return redirect()->route('password.forgot')->withErrors(['identifier' => 'Inicia el proceso nuevamente.']);
        }
        return view('auth.password-2fa');
    }

    public function challengeSubmit(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('password.forgot')->withErrors(['identifier' => 'Sesión expirada.']);
        }

        $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:totp,backup'],
        ]);

        $key = 'pr2fa:attempts:' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Demasiados intentos. Intenta en ' . RateLimiter::availableIn($key) . 's.']);
        }

        $ok = false;

        if ($request->type === 'totp') {
            if (!$user->mfa_secret) {
                RateLimiter::hit($key, 60);
                return back()->withErrors(['code' => 'Este usuario no tiene 2FA configurado.']);
            }
            $google2fa = app('pragmarx.google2fa');
            $ok = $google2fa->verifyKey($user->mfa_secret, $request->code);
        } else {
            // backup code
            $codes = BackupCode::where('user_id', $user->id)
                ->whereNull('used_at')
                ->get();

            foreach ($codes as $row) {
                if (Hash::check($request->code, $row->hash)) {
                    $ok = true;
                    $row->used_at = now();
                    $row->save();
                    break;
                }
            }
        }

        if (!$ok) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['code' => 'Código inválido.']);
        }

        RateLimiter::clear($key);

        $token = bin2hex(random_bytes(16));
        Cache::put('pr2fa:token:' . $token, $user->id, now()->addMinutes(5));

        $request->session()->forget(['pr2fa_user_id', 'pr2fa_expires']);

        return redirect()->route('password.reset', ['t' => $token]);
    }

    public function resetForm(Request $request)
    {
        $token = $request->query('t');
        if (!$token || !Cache::has('pr2fa:token:' . $token)) {
            return redirect()->route('password.forgot')->withErrors(['identifier' => 'Token inválido o expirado.']);
        }
        return view('auth.password-reset', ['token' => $token]);
    }

    public function resetSubmit(Request $request)
    {
        $data = $request->validate([
            'token'    => ['required', 'string'],
            'password'  => ['required','confirmed', PasswordRules::strong()]
        ]);

        $cacheKey = 'pr2fa:token:' . $data['token'];
        $userId = Cache::get($cacheKey);
        if (!$userId) {
            return redirect()->route('password.forgot')->withErrors(['identifier' => 'Token inválido o expirado.']);
        }

        $user = User::find($userId);
        if (!$user) {
            Cache::forget($cacheKey);
            return redirect()->route('password.forgot')->withErrors(['identifier' => 'Usuario no encontrado.']);
        }

        $user->password = Hash::make($data['password']);
        $user->save();

        Cache::forget($cacheKey);

        return redirect()->route('login')->with('status', 'Contraseña actualizada. Ahora inicia sesión.');
    }

    private function pendingUser(Request $request): ?User
    {
        $uid = $request->session()->get('pr2fa_user_id');
        $exp = (int) $request->session()->get('pr2fa_expires', 0);

        if (!$uid || $exp < now()->timestamp) {
            return null;
        }
        return User::find($uid);
    }
}
