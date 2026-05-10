<?php

// ================================================================
// app/Models/Arrondissement.php
// ================================================================

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Arrondissement extends Model
{
    protected $table = 'arrondissements';

    protected $fillable = [
        'commune_id',
        'nom',
        'numero',
    ];

    protected $casts = [
        'numero' => 'integer',
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class, 'commune_id');
    }

    public function centresSante(): HasMany
    {
        return $this->hasMany(CentreSante::class, 'arrondissement_id');
    }

    // ── SCOPES ────────────────────────────────────────────────

    public function scopeDeLaCommune($query, int $communeId)
    {
        return $query->where('commune_id', $communeId);
    }

    /** Trier par numéro officiel */
    public function scopeOrdonnes($query)
    {
        return $query->orderBy('numero');
    }
}
