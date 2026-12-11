<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DemandeArgent extends Model
{
    protected $table = "demandes_argent";

    protected $fillable = [
        "foyer_id",
        "membre_id",
        "montant",
        "motif",
        "statut",
        "commentaire",
        "traite_par",
        "date_traitement",
    ];

    public function membre(): BelongsTo
    {
        return $this->belongsTo(Membre::class);
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(User::class, "traite_par");
    }

    public function traiteur(): BelongsTo
    {
        return $this->traitePar();
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class, "demande_id");
    }

    public function historique(): HasMany
    {
        return $this->hasMany(DemandeStatutHistorique::class, "demande_id")
            ->orderBy("created_at")
            ->orderBy("id");
    }
}