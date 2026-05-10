<?php

namespace App\Models;

use App\Enums\TypeCentreEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class CentreSante extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'centres_sante';

    protected $fillable = [
        'nom',
        'type_centre',
        'district_id',
        'commune_id',
        'arrondissement_id',
        'ville',
        'telephone',
    ];

    protected $casts = [
        'type_centre' => TypeCentreEnum::class,
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class, 'commune_id');
    }

    public function arrondissement(): BelongsTo
    {
        return $this->belongsTo(Arrondissement::class, 'arrondissement_id');
    }

    public function notificateurs(): HasMany
    {
        return $this->hasMany(Notificateur::class, 'centre_sante_id');
    }

    // ── ACCESSEURS ────────────────────────────────────────────

    /**
     * Retourne la localisation réelle du centre
     * selon la FK renseignée (district, commune ou arrondissement)
     */
    public function getLocalisationAttribute(): ?Model
    {
        return $this->arrondissement
            ?? $this->commune
            ?? $this->district;
    }

    /**
     * Retourne le libellé complet de localisation
     * Ex: "Poto-Poto, Brazzaville" ou "Owando, Cuvette"
     */
    public function getLocalisationLabelAttribute(): string
    {
        if ($this->arrondissement) {
            $communeNom = $this->arrondissement->commune?->nom;
            return $this->arrondissement->nom
                . ($communeNom ? ', ' . $communeNom : '');
        }
        if ($this->commune) {
            $deptNom = $this->commune->departement?->nom;
            return $this->commune->nom
                . ($deptNom ? ', ' . $deptNom : '');
        }
        if ($this->district) {
            $deptNom = $this->district->departement?->nom;
            return $this->district->nom
                . ($deptNom ? ', ' . $deptNom : '');
        }
        return 'Localisation non renseignée';
    }

    // ── SCOPES ────────────────────────────────────────────────

    public function scopePublics($query)
    {
        return $query->where('type_centre', TypeCentreEnum::Public);
    }

    public function scopePrives($query)
    {
        return $query->where('type_centre', TypeCentreEnum::Prive);
    }

    public function scopeRecherche($query, string $terme)
    {
        return $query->where('nom', 'like', "%{$terme}%")
                     ->orWhere('ville', 'like', "%{$terme}%");
    }

    public function scopeDansDistrict($query, int $districtId)
    {
        return $query->where('district_id', $districtId);
    }

    public function scopeDansCommune($query, int $communeId)
    {
        return $query->where('commune_id', $communeId);
    }

    public function scopeDansArrondissement($query, int $arrondissementId)
    {
        return $query->where('arrondissement_id', $arrondissementId);
    }
}
