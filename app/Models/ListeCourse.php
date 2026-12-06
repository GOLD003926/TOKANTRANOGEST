<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListeCourse extends Model
{
    protected $table = "liste_courses";

    protected $fillable = [
        "foyer_id",
        "semaine_debut",
        "article",
        "quantite",
        "prix_estime",
        "achete",
        "ajoute_par",
    ];

    protected $casts = [
        "quantite" => "float",
        "prix_estime" => "float",
        "achete" => "boolean",
    ];
}