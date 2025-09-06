<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\BackupCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use BaconQrCode\Writer;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;

class MfaController extends Controller
{
    /** Obtiene el usuario autenticado desde el atributo, cookie o header. */
    private function currentUser(Request $request): ?User
    {
        $user = $request->attributes->get('auth_user');
        if ($user instanceof User) {
            return $user;
        }

        $token = $request->cookie('access_token');
        if (!$token && $request->hasHeader('Authorization')) {
            $hdr = $request->header('Authorization');
            if (str_starts_with($hdr, 'Bearer ')) {
                $token = substr($hdr, 7);
            }
        }
        if (!$token) {
            return null;
        }

        try {
            return JWTAuth::setToken($token)->authenticate();
        } catch (JWTException $e) {
            return null;
        }
    }

    public function setup(Request $request)
    {
        $user = $this->currentUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        if (($user->mfa_enabled ?? false) && !empty($user->mfa_secret)) {
            return back()->with('status', '2FA ya está habilitado');
        }

        $google2fa = app('pragmarx.google2fa');
        $secret = $google2fa->generateSecretKey();

        $user->mfa_secret = $secret;   // recuerda tener cast 'encrypted' en el modelo
        $user->save();

        $issuer  = urlencode(config('app.name', 'LaravelApp'));
        $otpauth = "otpauth://totp/{$issuer}:{$user->email}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";

        $renderer = new ImageRenderer(new RendererStyle(240), new SvgImageBackEnd());
        $writer   = new Writer($renderer);
        $qrSvg    = $writer->writeString($otpauth);
        $qr_base64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        return view('auth.mfa-setup', ['qr_base64' => $qr_base64, 'secret' => $secret]);
    }

    public function verifySetup(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $user = $this->currentUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        $google2fa = app('pragmarx.google2fa');
        if (!$google2fa->verifyKey($user->mfa_secret, $request->code, 1)) {
            return back()->withErrors(['code' => 'Código inválido.']);
        }

        $user->mfa_enabled = true;
        $user->save();

        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $c = strtoupper(str()->random(10));
            BackupCode::create(['user_id' => $user->id, 'hash' => Hash::make($c)]);
            $codes[] = $c;
        }

        return view('auth.mfa-backups', ['codes' => $codes]);
    }

    public function disable(Request $request)
    {
        $request->validate(['code' => 'required|string']);

        $user = $this->currentUser($request);
        if (!$user) {
            return redirect()->route('login');
        }

        $google2fa = app('pragmarx.google2fa');
        if (!$google2fa->verifyKey($user->mfa_secret, $request->code, 1)) {
            return back()->withErrors(['code' => 'Código inválido.']);
        }

        $user->mfa_enabled = false;
        $user->mfa_secret  = null;
        $user->save();
        $user->backupCodes()->delete();

        return back()->with('status', '2FA deshabilitado.');
    }
    public function showChallenge()
    {
        return view('auth.mfa-challenge');
    }
    public function challenge(Request $request)
    {
        $request->validate([
            'code'        => 'nullable|string',
            'backup_code' => 'nullable|string',
        ]);

        $temp = $request->cookie('mfa_token');
        if (!$temp) {
            return redirect()->route('login')->withErrors(['login' => 'Sesión MFA expirada.']);
        }

        try {
            $payload = JWTAuth::setToken($temp)->getPayload();
            if ($payload->get('purpose') !== 'mfa') {
                throw new \Exception('Propósito inválido');
            }
            /** @var User $user */
            $user = User::findOrFail($payload->get('sub'));
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors(['login' => 'Sesión MFA inválida.']);
        }

        $ok = false;
        $google2fa = app('pragmarx.google2fa');

        if ($request->filled('code')) {
            $ok = $google2fa->verifyKey($user->mfa_secret, $request->code, 1);
        } elseif ($request->filled('backup_code')) {
            $candidate = $request->backup_code;
            $row = $user->backupCodes()->whereNull('used_at')->get()->first(
                fn($bc) => Hash::check($candidate, $bc->hash)
            );
            if ($row) {
                $row->used_at = now();
                $row->save();
                $ok = true;
            }
        }

        if (!$ok) {
            return back()->withErrors(['code' => 'Código inválido.'])->withInput();
        }
        $ttl = config('jwt.ttl', 120);
        JWTAuth::factory()->setTTL($ttl);
        $token = JWTAuth::claims(['amr' => ['pwd', 'otp']])->fromUser($user);

        $accessCookie = cookie('access_token', $token, $ttl, '/', null, $request->isSecure(), true, false, 'Lax');
        $forgetMfa    = cookie()->forget('mfa_token', '/', null);
        return redirect('/home')->cookie($accessCookie)->withCookie($forgetMfa);
    }
}
