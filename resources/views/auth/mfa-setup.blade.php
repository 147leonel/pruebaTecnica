<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Activar 2FA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
  <h3>Habilitar verificación en dos pasos</h3>
  <p>Escanea este código QR con Google Authenticator (o similar) y escribe el código de 6 dígitos para confirmar.</p>

  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
  @endif

  <div class="my-3">
    <img src="{{ $qr_base64 }}" alt="QR 2FA" style="max-width: 240px;">
  </div>

  <form method="POST" action="{{ route('mfa.verifySetup') }}" style="max-width:320px">
    @csrf
    <label class="form-label">Código TOTP</label>
    <input name="code" class="form-control mb-3" placeholder="123456" required autocomplete="one-time-code">
    <button class="btn btn-primary w-100">Confirmar y activar 2FA</button>
  </form>

  <p class="mt-3 text-muted"><small>Secreto (opcional): <code>{{ $secret }}</code></small></p>
</body>
</html>
