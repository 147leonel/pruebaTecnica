<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function showCreate()
    {
        return view('createUser');
    }
    public function create(Request $request)
    {
        $data = $request->validate([
            'user'     => ['required', 'string', 'max:255', 'unique:user,user'],
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'  => ['required','confirmed', PasswordRules::strong()],
        ], [
            'user.unique'  => 'Ese nombre de usuario ya está en uso.',
            'email.unique' => 'Ya existe un usuario con este correo.',
        ]);

        $u = new User();
        $u->user  = $data['user'];
        $u->name  = $data['name'];
        $u->email = $data['email'];
        $u->password = bcrypt($data['password']);
        $u->save();

        return redirect('login')->with('status', 'Usuario creado');
    }
}
