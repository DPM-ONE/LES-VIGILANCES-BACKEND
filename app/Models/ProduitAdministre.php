<?php

namespace App\Models;

use App\Enums\VoieAdministrationEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProduitAdministre extends Model
{
    protected $table = 'produits_administres';

    protected $fillable = [
        'fiche_id',
        'ordre_suspicion',
        'nom_produit',
        'presentation',
        'est_diluant',
        'fabricant',
        'numero_lot',
        'dose',
        'modalite_prise',
        'voie_administration',
        'site_administration',
        'date_debut',
        'date_arret',
        'motif_administration',
    ];

    protected $casts = [
        'voie_administration' => VoieAdministrationEnum::class,
        'est_diluant'         => 'boolean',
        'date_debut'          => 'date',
        'date_arret'          => 'date',
        'ordre_suspicion'     => 'integer',
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function fiche(): BelongsTo
    {
        return $this->belongsTo(FicheNotification::class, 'fiche_id');
    }

    // ── ACCESSEURS ────────────────────────────────────────────

    /**
     * Durée d'exposition en jours
     * Retourne null si l'une des deux dates est absente
     */
    public function getDureeExpositionAttribute(): ?int
    {
        if (! $this->date_debut || ! $this->date_arret) {
            return null;
        }
        return $this->date_debut->diffInDays($this->date_arret);
    }

    /**
     * Libellé complet du produit
     * Ex: "Amoxicilline — comprimé 500mg"
     */
    public function getNomCompletAttribute(): string
    {
        return $this->presentation
            ? $this->nom_produit . ' — ' . $this->presentation
            : $this->nom_produit;
    }

    /**
     * Indique si c'est le suspect principal
     */
    public function getEstSuspectPrincipalAttribute(): bool
    {
        return $this->ordre_suspicion === 1 && ! $this->est_diluant;
    }

    // ── SCOPES ────────────────────────────────────────────────

    /** Suspects uniquement (pas les diluants) */
    public function scopeSuspects($query)
    {
        return $query->where('est_diluant', false);
    }

    /** Suspect principal */
    public function scopeSuspectPrincipal($query)
    {
        return $query->where('ordre_suspicion', 1)
                     ->where('est_diluant', false);
    }

    /** Recherche par numéro de lot — alertes qualité */
    public function scopeDuLot($query, string $numeroLot)
    {
        return $query->where('numero_lot', $numeroLot);
    }

    /** Recherche par nom de produit */
    public function scopeDuProduit($query, string $nomProduit)
    {
        return $query->where('nom_produit', 'like', "%{$nomProduit}%");
    }

    /** Produits par voie d'administration */
    public function scopeVoie($query, VoieAdministrationEnum $voie)
    {
        return $query->where('voie_administration', $voie);
    }
}
