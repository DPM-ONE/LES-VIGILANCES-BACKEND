<?php
// ----------------------------------------------------------------
// app/Enums/OutcomeEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum OutcomeEnum: string
{
    case Gueri              = 'gueri';
    case GueriAvecSequelles = 'gueri_avec_sequelles';
    case GuerisonEnCours    = 'guerison_en_cours';
    case Aggravation        = 'aggravation';
    case Decede             = 'decede';
    case Inconnu            = 'inconnu';

    public function label(): string
    {
        return match($this) {
            self::Gueri              => 'Guéri',
            self::GueriAvecSequelles => 'Guéri avec séquelles',
            self::GuerisonEnCours    => 'Guérison en cours',
            self::Aggravation        => 'Aggravation',
            self::Decede             => 'Décédé',
            self::Inconnu            => 'Inconnu',
        };
    }

    /**
     * Cas graves selon définition ICH E2A
     * → Déclenchent une procédure d'investigation accélérée
     */
    public function estGrave(): bool
    {
        return in_array($this, [
            self::Decede,
            self::GueriAvecSequelles,
            self::Aggravation,
        ]);
    }
}
