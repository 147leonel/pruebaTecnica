<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Verificación 2FA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4" style="max-width:420px;">
  <h3>Verificación 2FA</h3>

  @if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
  @endif
  @if (session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
  @endif

  <form method="POST" action="{{ route('mfa.challenge.post') }}" class="mt-3">
    @csrf

    <label class="form-label">Código del Authenticator</label>
    <input name="code" class="form-control mb-3" placeholder="123456" autocomplete="one-time-code">

    <div class="text-center text-muted my-2">— o —</div>

    <label class="form-label">Código de respaldo</label>
    <input name="backup_code" class="form-control mb-3" placeholder="ABCD123456">

    <button class="btn btn-primary w-100">Verificar</button>
  </form>
</body>
</html>
