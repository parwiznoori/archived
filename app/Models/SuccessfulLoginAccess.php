<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SuccessfulLoginAccess extends Model
{
    protected $table = 'successful_login_accesses';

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
        'login_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_vpn' => 'boolean',
        'is_proxy' => 'boolean',
        'is_tor' => 'boolean',
        'is_hosting' => 'boolean',
        'login_at' => 'datetime',
    ];
}
