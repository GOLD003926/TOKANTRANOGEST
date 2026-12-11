<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Model
{
    protected $fillable = [
        "nom",
        "email",
        "pending_email",
        "password",
        "role_id",
        "actif",
        "email_verified_at",
    ];

    protected $hidden = ["password"];

    protected $casts = ["actif" => "boolean"];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function membre(): HasOne
    {
        return $this->hasOne(Membre::class);
    }

    public function preference(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }
}
