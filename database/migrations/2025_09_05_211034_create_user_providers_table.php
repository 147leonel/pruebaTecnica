<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_providers', function (Blueprint $t) {
            $t->id();
            $t->foreignIdFor(User::class)
                ->constrained()
                ->cascadeOnDelete();
            $t->string('provider');       // 'google'|'facebook'
            $t->string('provider_id');    // id en el proveedor
            $t->string('provider_email')->nullable();
            $t->string('avatar')->nullable();
            $t->string('token', 2048)->nullable();
            $t->timestamps();
            $t->unique(['provider', 'provider_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_providers');
    }
};
