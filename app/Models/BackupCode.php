<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackupCode extends Model
{
    protected $fillable = ['user_id', 'hash', 'used_at'];
    protected $casts = ['used_at' => 'datetime'];
    //
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
