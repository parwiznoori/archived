<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FailedLoginAttempt extends Model
{
    protected $table = 'failed_login_attempts';

    protected $fillable = [
        'user_id',
        'user_type',
        'username',
        'email',
        'ip_address',
        'browser',
        'browser_version',
        'operating_system',
        'device',
        'country',
        'country_code',
        'city',
        'region',
        'isp',
        'is_vpn',
        'is_proxy',
        'is_tor',
        'is_hosting',
        'latitude',
        'longitude',
        'attempt_count',
        'failure_reason',
        'lockout_level',
        'blocked_until',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'attempt_count' => 'integer',
        'lockout_level' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_vpn' => 'boolean',
        'is_proxy' => 'boolean',
        'is_tor' => 'boolean',
        'is_hosting' => 'boolean',
        'blocked_until' => 'datetime',
    ];
}
