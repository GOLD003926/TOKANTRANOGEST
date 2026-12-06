<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Foyer extends Model
{
    protected $fillable = ["nom", "devise", "nb_adultes", "nb_enfants"];

    public function membres(): HasMany
    {
        return $this->hasMany(Membre::class);
    }
}
