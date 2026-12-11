<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class EmailVerificationToken extends Model
{
    public $timestamps = false;

    protected $fillable = [
        "user_id",
        "email",
        "token_hash",
        "created_at",
        "expires_at",
        "used_at",
    ];
}
