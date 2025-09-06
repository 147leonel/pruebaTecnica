<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
    <title>Nueva contraseña</title>
</head>

<body class="container py-5">
    <div class="row justify-content-center">
        <div class=" col-md-8 border p-4 rounded-4">

            <h2 class="flex text-center">Define tu nueva contraseña</h2>
        
            @if ($errors->any())
                <div style="color:#b00">{{ $errors->first() }}</div>
            @endif
        
            <form method="POST" action="{{ route('password.reset.post') }}">
                @csrf
                <div class="  flex justify-content-center">

                    <input type="hidden" name="token" value="{{ $token }}">
                    <label>Nueva contraseña</label><br>
                    <input class="form-control" type="password" name="password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}"
                        title="Mínimo 8 caracteres, con mayúscula, minúscula y número" required>
                    <br><label>Confirmar contraseña</label><br>
                    <input class="form-control mb-3" type="password" name="password_confirmation" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}"
                        title="Mínimo 8 caracteres, con mayúscula, minúscula y número" required>
                </div>
                <button class=" btn btn-primary w-100" type="submit">Guardar</button>
            </form>
        </div>
    </div>

</body>

</html>