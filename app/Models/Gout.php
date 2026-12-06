<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gout extends Model
{
    protected $table = "gouts";

    protected $fillable = ["membre_id", "aliment", "avis"];

    public function membre(): BelongsTo
    {
        return $this->belongsTo(Membre::class);
    }
}
