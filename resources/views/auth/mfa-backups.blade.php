<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Códigos de respaldo 2FA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4" style="max-width:540px;">
  <h4>Códigos de respaldo</h4>
  <p class="text-muted">Guárdalos ahora. Cada código puede usarse una sola vez si pierdes tu app 2FA.</p>

  <div class="card">
    <div class="card-body">
      <ul class="mb-0">
        @foreach ($codes as $c)
          <li><code>{{ $c }}</code></li>
        @endforeach
      </ul>
    </div>
  </div>

  <a href="{{route('homeView')}}" class="btn btn-primary mt-3">Ir a home</a>
</body>
</html>
