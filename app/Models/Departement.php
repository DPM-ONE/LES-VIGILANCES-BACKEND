<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departement extends Model
{
    protected $table = 'departements';

    protected $fillable = [
        'nom',
        'chef_lieu',
        'code',
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function districts(): HasMany
    {
        return $this->hasMany(District::class, 'departement_id');
    }

    public function communes(): HasMany
    {
        return $this->hasMany(Commune::class, 'departement_id');
    }

    // ── SCOPES ────────────────────────────────────────────────

    /** Recherche par nom ou code */
    public function scopeRecherche($query, string $terme)
    {
        return $query->where('nom', 'like', "%{$terme}%")
                     ->orWhere('code', 'like', "%{$terme}%");
    }
}
