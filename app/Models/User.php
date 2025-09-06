<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements JWTSubject
{
    protected $fillable = [
        'user',
        'name',
        'email',
        'password',
        'mfa_enabled',
        'mfa_secret',
    ];
    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
    ];
    protected $casts = [
        'mfa_enabled' => 'boolean',
        'mfa_secret' => 'encrypted',
    ];
    protected $table = "user";
    protected function fields(): Attribute
    {
        return Attribute::make(
            set: function ($value) {
                return strtolower($value);
            }
        );
    }
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }
    public function getJWTCustomClaims()
    {
        return [];
    }
    public function backupCodes()
    {
        return $this->hasMany(\App\Models\BackupCode::class);
    }
    public function providers()
    {
        return $this->hasMany(\App\Models\UserProvider::class);
    }
}
