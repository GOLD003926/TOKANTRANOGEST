<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Enveloppe extends Model
{
    protected $table = "enveloppes";

    protected $fillable = ["foyer_id", "nom", "budget_prevu"];
}
