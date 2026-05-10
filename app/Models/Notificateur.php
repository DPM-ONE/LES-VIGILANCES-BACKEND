<?php

namespace App\Models;

use App\Enums\ProfessionEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;

class Notificateur extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'notificateurs';

    protected $fillable = [
        'nom',
        'prenom',
        'profession',
        'specialite',
        'telephone',
        'email',
        'lieu_exercice',
        'photo',
        'centre_sante_id',
    ];

    protected $casts = [
        'profession' => ProfessionEnum::class,
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function centreSante(): BelongsTo
    {
        return $this->belongsTo(CentreSante::class, 'centre_sante_id');
    }

    public function fichesNotification(): HasMany
    {
        return $this->hasMany(FicheNotification::class, 'notificateur_id');
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'notificateur_id');
    }

    // ── ACCESSEURS ────────────────────────────────────────────

    /** URL publique de la photo (null si aucune) */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::disk('public')->url($this->photo) : null;
    }

    /** Nom complet : Prénom NOM */
    public function getNomCompletAttribute(): string
    {
        return mb_convert_case($this->prenom, MB_CASE_TITLE, 'UTF-8') . ' ' . mb_strtoupper($this->nom, 'UTF-8');
    }

    /**
     * Libellé professionnel complet
     * Ex: "Médecin — Cardiologie" ou "Infirmier(ère)"
     */
    public function getProfessionLabelAttribute(): string
    {
        if ($this->profession === ProfessionEnum::Autre && $this->specialite) {
            return $this->specialite;
        }
        $label = $this->profession?->label() ?? '';
        if ($this->profession === ProfessionEnum::Medecin && $this->specialite) {
            $label .= ' — ' . $this->specialite;
        }
        return $label;
    }

    // ── SCOPES ────────────────────────────────────────────────

    public function scopeMedecins($query)
    {
        return $query->where('profession', ProfessionEnum::Medecin);
    }

    public function scopePharmaciens($query)
    {
        return $query->where('profession', ProfessionEnum::Pharmacien);
    }

    public function scopeRecherche($query, string $terme)
    {
        return $query->where('nom', 'like', "%{$terme}%")
            ->orWhere('prenom', 'like', "%{$terme}%")
            ->orWhere('email', 'like', "%{$terme}%");
    }

    public function scopeDuCentre($query, int $centreId)
    {
        return $query->where('centre_sante_id', $centreId);
    }
}
