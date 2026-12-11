<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends Model
{
    protected $table = "user_preferences";

    protected $fillable = ["user_id", "langue", "notifications"];

    protected $casts = ["notifications" => "boolean"];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
