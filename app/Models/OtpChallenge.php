<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpChallenge extends Model
{
    protected $fillable = ['mobile', 'purpose', 'code_hash', 'payload', 'attempts', 'expires_at', 'resend_at', 'consumed_at'];

    protected $hidden = ['code_hash', 'payload'];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted:array',
            'expires_at' => 'datetime',
            'resend_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
