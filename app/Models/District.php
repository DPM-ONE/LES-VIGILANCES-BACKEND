<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    protected $table = 'districts';

    protected $fillable = [
        'departement_id',
        'nom',
        'chef_lieu',
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function departement(): BelongsTo
    {
        return $this->belongsTo(Departement::class, 'departement_id');
    }

    public function centresSante(): HasMany
    {
        return $this->hasMany(CentreSante::class, 'district_id');
    }

    // ── SCOPES ────────────────────────────────────────────────

    public function scopeRecherche($query, string $terme)
    {
        return $query->where('nom', 'like', "%{$terme}%")
                     ->orWhere('chef_lieu', 'like', "%{$terme}%");
    }

    public function scopeDuDepartement($query, int $departementId)
    {
        return $query->where('departement_id', $departementId);
    }
}
