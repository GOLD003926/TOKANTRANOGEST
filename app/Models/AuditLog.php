<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Journal des actions sensibles. Aucun mot de passe, hash ou jeton n'y est écrit.
 * Les colonnes acteur_nom et acteur_email gardent une copie même si le compte est supprimé.
 */
final class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        "user_id",
        "acteur_nom",
        "acteur_email",
        "action",
        "cible_type",
        "cible_id",
        "details",
        "ip",
        "created_at",
    ];

    protected $casts = [
        "user_id" => "integer",
        "cible_id" => "integer",
        "created_at" => "datetime",
    ];

    public function acteur(): BelongsTo
    {
        return $this->belongsTo(User::class, "user_id");
    }
}
