<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <title>Olvidé mi contraseña</title>
</head>

<body class="container py-5">
    <div class="row justify-content-center">
        <div class=" col-md-8 border p-4 rounded-4">
            <h2 class="flex text-center">Olvidé mi contraseña</h2>
            @if ($errors->any())
                <div style="color:#b00">{{ $errors->first() }}</div>
            @endif
            @if (session('status'))
                <div style="color:#070">{{ session('status') }}</div>
            @endif
        
            <form method="POST" action="{{ route('password.forgot.post') }}">
                @csrf
                <div class="mb-3">
                    <label>Usuario o correo</label><br>
                    <input type="text" name="identifier" class="w-100" value="{{ old('identifier') }}" required>
                </div>
                <button class=" btn btn-primary w-100" type="submit">Continuar</button>
            </form>
        </div>
    </div>

</body>

</html>