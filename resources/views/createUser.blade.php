<!doctype html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="container">
    <div class=" text-end m-4 d-flex justify-content-end">
        <form action="{{route('homeView')}}">
            <button type="submit" class="btn btn-primary mx-2">Regresar</button>
        </form>
    </div>
    <div class="row justify-content-center">
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="col-md-6 border rounded-4 border-primary p-4">
            <h3 class="mb-3 text-center">Registrarse</h3>

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{route('newUser')}}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Usuario</label>
                    <input type="text" class="form-control" id="user" name="user" placeholder="ejemplo123" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="name" name="name" placeholder="Juan Perez" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="ejemplo@gmail.com"
                        required>
                </div>
                <label>Contraseña</label><br>
                <input type="password" name="password" class="form-control" minlength="8"
                    pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}"
                    title="Mínimo 8 caracteres, con mayúscula, minúscula y número" required>
                <br><label>Confirmar contraseña</label><br>
                <input type="password" name="password_confirmation" class="form-control" minlength="8"
                    pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}"
                    title="Mínimo 8 caracteres, con mayúscula, minúscula y número" required>
                <button class="btn btn-primary w-100 mt-3" type="submit">Crear</button>
            </form>
        </div>
    </div>
</body>

</html>