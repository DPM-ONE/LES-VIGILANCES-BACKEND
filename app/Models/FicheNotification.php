<?php

namespace App\Models;

use App\Enums\AgeUniteEnum;
use App\Enums\DelaiUniteEnum;
use App\Enums\ModePlanteEnum;
use App\Enums\OutcomeEnum;
use App\Enums\SexeEnum;
use App\Enums\StatutFicheEnum;
use App\Enums\StrategieVaccinaleEnum;
use App\Enums\TypeCentreEnum;
use App\Enums\TypePrescriptionEnum;
use App\Enums\TypeVigilanceEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

class FicheNotification extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'fiches_notification';

    protected $fillable = [
        // Identifiant & type
        'code_fiche',
        'type_vigilance',
        'statut',
        'notificateur_id',
        'latitude',
        'longitude',

        // Bloc A — Patient
        'patient_initiale_nom',
        'patient_initiale_prenom',
        'patient_sexe',
        'patient_age',
        'patient_age_unite',
        'patient_grossesse',
        'patient_age_gestationnel_sa',
        'patient_localite',
        'patient_telephone',
        'patient_antecedents',

        // Bloc B — Événement
        'evenement_libelle',
        'evenement_description',
        'evenement_date_apparition',
        'evenement_delai_valeur',
        'evenement_delai_unite',
        'diagnostics_differentiels',

        // Bloc C — Conduite adoptée
        'conduite_arret_produit',
        'conduite_reduction_dose',
        'conduite_traitement_correcteur',
        'conduite_traitement_detail',
        'conduite_hospitalisation',
        'conduite_prolongation_hospit',

        // Bloc D — Outcome
        'evaluation_date',
        'evaluation_outcome',

        // Bloc E — Contexte
        'type_prescription',
        'type_centre',
        'strategie_vaccinale',
        'strategie_vaccinale_detail',

        // Bloc F — Plante médicinale
        'plante_impliquee',
        'plante_nom',
        'plante_partie_quantite',
        'plante_mode_preparation',
        'plante_preparation_detail',
        'plante_description',

        // Bloc G — Rechallenge / Dechallenge
        'rechallenge_readministration',
        'rechallenge_reapparition_ei',
        'dechallenge_arret_diminution',
        'dechallenge_disparition_ei',
        'description_imputabilite',
    ];

    protected $casts = [
        // Enums
        'type_vigilance'         => TypeVigilanceEnum::class,
        'statut'                 => StatutFicheEnum::class,
        'patient_sexe'           => SexeEnum::class,
        'patient_age_unite'      => AgeUniteEnum::class,
        'evenement_delai_unite'  => DelaiUniteEnum::class,
        'evaluation_outcome'     => OutcomeEnum::class,
        'type_prescription'      => TypePrescriptionEnum::class,
        'type_centre'            => TypeCentreEnum::class,
        'strategie_vaccinale'    => StrategieVaccinaleEnum::class,
        'plante_mode_preparation'=> ModePlanteEnum::class,

        // Dates
        'evenement_date_apparition' => 'date',
        'evaluation_date'           => 'date',

        // Booléens
        'patient_grossesse'              => 'boolean',
        'conduite_arret_produit'         => 'boolean',
        'conduite_reduction_dose'        => 'boolean',
        'conduite_traitement_correcteur' => 'boolean',
        'conduite_hospitalisation'       => 'boolean',
        'conduite_prolongation_hospit'   => 'boolean',
        'plante_impliquee'               => 'boolean',

        // Booléens nullables (NULL = non renseigné, OMS rechallenge)
        'rechallenge_readministration' => 'boolean',
        'rechallenge_reapparition_ei'  => 'boolean',
        'dechallenge_arret_diminution' => 'boolean',
        'dechallenge_disparition_ei'   => 'boolean',
    ];

    // ── RELATIONS ─────────────────────────────────────────────

    public function notificateur(): BelongsTo
    {
        return $this->belongsTo(Notificateur::class, 'notificateur_id');
    }

    public function produitsAdministres(): HasMany
    {
        return $this->hasMany(ProduitAdministre::class, 'fiche_id')
                    ->orderBy('ordre_suspicion');
    }

    /** Produit suspect principal (ordre_suspicion = 1, non diluant) */
    public function produitSuspect(): HasMany
    {
        return $this->hasMany(ProduitAdministre::class, 'fiche_id')
                    ->where('ordre_suspicion', 1)
                    ->where('est_diluant', false);
    }

    // ── ACCESSEURS GPS ────────────────────────────────────────

    public function getGoogleMapsUrlAttribute(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) return null;
        return "https://www.google.com/maps?q={$this->latitude},{$this->longitude}";
    }

    public function getCoordonneesGpsAttribute(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) return null;
        return "{$this->latitude},{$this->longitude}";
    }

    // ── ACCESSEURS MÉTIER ─────────────────────────────────────

    /**
     * Identité pseudonymisée du patient
     * Ex: "M.K., 34 ans, Masculin"
     */
    public function getIdentitePatientAttribute(): string
    {
        $parties = [];

        $initiales = trim(
            ($this->patient_initiale_nom    ? strtoupper($this->patient_initiale_nom) . '.' : '') . ' ' .
            ($this->patient_initiale_prenom ? strtoupper($this->patient_initiale_prenom) . '.' : '')
        );
        if ($initiales !== '') {
            $parties[] = $initiales;
        }

        $parties[] = $this->patient_age
            ? $this->patient_age . ' ' . ($this->patient_age_unite?->label() ?? '')
            : 'âge inconnu';

        $sexe = $this->patient_sexe?->label();
        if ($sexe) {
            $parties[] = $sexe;
        }

        return implode(', ', $parties);
    }

    /**
     * Cas grave selon définition ICH E2A
     * Déclenche une procédure d'investigation accélérée
     */
    public function getEstGraveAttribute(): bool
    {
        return $this->evaluation_outcome?->estGrave() ?? false;
    }

    /**
     * Résultat du rechallenge OMS
     * true  = rechallenge positif (lien causal quasi certain)
     * false = rechallenge négatif
     * null  = non évaluable (données manquantes)
     */
    public function getRechallengePositifAttribute(): ?bool
    {
        if (is_null($this->rechallenge_readministration)) {
            return null;
        }
        return $this->rechallenge_readministration === true
            && $this->rechallenge_reapparition_ei === true;
    }

    /**
     * Résultat du dechallenge OMS
     * true  = dechallenge positif (arrêt → disparition EI)
     * false = dechallenge négatif
     * null  = non évaluable
     */
    public function getDechallengePositifAttribute(): ?bool
    {
        if (is_null($this->dechallenge_arret_diminution)) {
            return null;
        }
        return $this->dechallenge_arret_diminution === true
            && $this->dechallenge_disparition_ei === true;
    }

    /**
     * Délai formaté lisible
     * Ex: "3 jours", "12 heures", "2 mois"
     */
    public function getDelaiFormatteAttribute(): ?string
    {
        if (! $this->evenement_delai_valeur || ! $this->evenement_delai_unite) {
            return null;
        }
        return $this->evenement_delai_valeur . ' ' . $this->evenement_delai_unite->label();
    }

    /**
     * Transition de statut — vérifie si la transition est autorisée
     */
    public function peutTransitionnerVers(StatutFicheEnum $nouveauStatut): bool
    {
        return in_array($nouveauStatut, $this->statut->transitionsAutorisees());
    }

    // ── SCOPES MÉTIER ─────────────────────────────────────────

    /** Fiches EIM uniquement */
    public function scopeEim($query)
    {
        return $query->where('type_vigilance', TypeVigilanceEnum::EIM);
    }

    /** Fiches MAPI uniquement */
    public function scopeMapi($query)
    {
        return $query->where('type_vigilance', TypeVigilanceEnum::MAPI);
    }

    /** Fiches validées */
    public function scopeValidees($query)
    {
        return $query->where('statut', StatutFicheEnum::Validee);
    }

    /** Fiches en attente de traitement */
    public function scopeEnAttente($query)
    {
        return $query->whereIn('statut', [
            StatutFicheEnum::Soumise->value,
            StatutFicheEnum::EnCours->value,
        ]);
    }

    /** Cas graves (décès, séquelles, aggravation) */
    public function scopeCasGraves($query)
    {
        return $query->whereIn('evaluation_outcome', [
            OutcomeEnum::Decede->value,
            OutcomeEnum::GueriAvecSequelles->value,
            OutcomeEnum::Aggravation->value,
        ]);
    }

    /** Fiches avec hospitalisation */
    public function scopeHospitalises($query)
    {
        return $query->where(function ($q) {
            $q->where('conduite_hospitalisation', true)
              ->orWhere('conduite_prolongation_hospit', true);
        });
    }

    /** Fiches avec plante médicinale impliquée */
    public function scopeAvecPlante($query)
    {
        return $query->where('plante_impliquee', true);
    }

    /** Fiches impliquant une femme enceinte */
    public function scopeFemmesEnceintes($query)
    {
        return $query->where('patient_grossesse', true)
                     ->where('patient_sexe', SexeEnum::Feminin);
    }

    /** Fiches sur une période donnée */
    public function scopePeriode($query, string $debut, string $fin)
    {
        return $query->whereBetween('evenement_date_apparition', [$debut, $fin]);
    }

    /** Recherche textuelle (libellé événement ou description) */
    public function scopeRecherche($query, string $terme)
    {
        return $query->where(function ($q) use ($terme) {
            $q->where('evenement_libelle', 'like', "%{$terme}%")
              ->orWhere('evenement_description', 'like', "%{$terme}%")
              ->orWhere('code_fiche', 'like', "%{$terme}%");
        });
    }
}
