<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\ContestParticipant;
use App\Models\WonPrize;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_VIP = 'vip';
    public const ROLE_SIGNED_IN = 'signed-in';
    public const ROLE_GUEST = 'guest';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function participants()
    {
        return $this->hasMany(ContestParticipant::class);
    }

    public function prizes()
    {
        return $this->hasMany(WonPrize::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isVip(): bool
    {
        return in_array($this->role, [self::ROLE_VIP, self::ROLE_ADMIN], true);
    }

    public function isSignedIn(): bool
    {
        return $this->role === self::ROLE_SIGNED_IN;
    }
}
