<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commune extends Model
{
    protected $table = 'communes';

    protected $fillable = [
        'departement_id',
        'nom',
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    public function arrondissements(): HasMany
    {
        return $this->hasMany(Arrondissement::class, 'commune_id');
    }

    public function centresSante(): HasMany
    {
        return $this->hasMany(CentreSante::class, 'commune_id');
    }

    // ── SCOPES ────────────────────────────────────────────────

    public function scopeRecherche($query, string $terme)
    {
        return $query->where('nom', 'like', "%{$terme}%");
    }

    public function scopeDuDepartement($query, int $departementId)
    {
        return $query->where('departement_id', $departementId);
    }

    /** Communes avec arrondissements (Brazzaville, Pointe-Noire…) */
    public function scopeAvecArrondissements($query)
    {
        return $query->has('arrondissements');
    }
}
