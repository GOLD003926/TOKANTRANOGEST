<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $table = "categories";

    protected $fillable = ["foyer_id", "nom", "type"];
}
