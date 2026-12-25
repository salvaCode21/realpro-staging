<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'name', 'phone', 'email', 'city',
        'liquidity_tier', 'joint_preference', 'investment_interest',
        'pan_verified', 'kyc_complete',
    ];

    protected $hidden = [
        'otp', 'otp_expires_at', 'remember_token', 'password',
    ];

    protected $casts = [
        'pan_verified'  => 'boolean',
        'kyc_complete'  => 'boolean',
        'is_admin'      => 'boolean',
        'phone_verified_at' => 'datetime',
        'last_seen_at'  => 'datetime',
        'restricted_at' => 'datetime',
    ];
}
