<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    //Requisitos: min 8, mayúsculas+minúsculas, números */
    public static function strong(): Password
    {
        return Password::min(8)->mixedCase()->numbers();
    }
}
