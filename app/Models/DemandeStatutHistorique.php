<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Une ligne par changement de statut d'une demande d'argent. */
final class DemandeStatutHistorique extends Model
{
    public $timestamps = false;

    protected $table = "demande_statut_historique";

    protected $fillable = [
        "demande_id",
        "ancien_statut",
        "nouveau_statut",
        "user_id",
        "commentaire",
        "created_at",
    ];

    protected $casts = [
        "created_at" => "datetime",
    ];

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeArgent::class, "demande_id");
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, "user_id");
    }
}
