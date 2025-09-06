<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = new User();
        $user->user = "147leonel";
        $user->name = "Sergio Leonel";
        $user->email = "ser.leo.147@gmail.com";
        $user->password = bcrypt("12345678");
        $user->save();
    }
}
