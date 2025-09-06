<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Login</title>
</head>

<body class="container py-5">
    <div class="row justify-content-center">
        <div class=" col-md-8 border p-4 rounded-4">
            <h3 class=" text-center mb-4">Inicie Sesion</h3>
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <form action="{{route('login.post')}}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="">Usuario</label>
                    <input name="login" value="{{ old('login') }}" type="text" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="">Contraseña</label>
                    <input name="password" type="password" class="form-control" required>
                </div>
                <div class="form-check mb-3 d-flex justify-content-between">
                    <div>
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Recordarme</label>
                    </div>
                    <div>
                        <a class=" justify-content-end" href="{{ route('password.forgot') }}">Olvidé mi contraseña</a>
                    </div>
                </div>
                <button class=" btn btn-primary w-100" type="submit">Entrar</button>
                <div>
                    <a class=" justify-content-end" href="{{ route('password.forgot') }}">Registrate</a>
                </div>
            </form>
        </div>
        <div class="col-md-8 py-3">
            <div class="text-center">
                <a class=" justify-content-end" href="{{ route('showCreate') }}">Registrate</a>
            </div>
            <h6 class=" text-center mb-3 mt-3">Tambien ingresa con</h6>
            {{-- <button class=" btn btn-primary w-100 mb-3" type="submit">Facebook</button> --}}
            <form action="{{ route('oauth.google') }}">
                <button class=" btn btn-info w-100" type="submit">Google</button>
            </form>
        </div>
    </div>
</body>

</html>