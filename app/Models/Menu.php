<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    public $timestamps = false;

    protected $table = "menu";

    protected $fillable = ["parent_id", "libelle", "url", "icone", "ordre", "actif"];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, "menu_role", "menu_id", "role_id");
    }

    public function enfants(): HasMany
    {
        return $this->hasMany(self::class, "parent_id")->orderBy("ordre");
    }
}
