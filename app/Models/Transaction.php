<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $table = "transactions";

    protected $fillable = [
        "foyer_id",
        "type",
        "montant",
        "frequence",
        "description",
        "date_transaction",
        "enveloppe_id",
        "categorie_id",
        "membre_id",
        "auteur_id",
        "demande_id",
    ];

    public function foyer(): BelongsTo
    {
        return $this->belongsTo(Foyer::class);
    }

    public function enveloppe(): BelongsTo
    {
        return $this->belongsTo(Enveloppe::class);
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function membre(): BelongsTo
    {
        return $this->belongsTo(Membre::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, "auteur_id");
    }
}
