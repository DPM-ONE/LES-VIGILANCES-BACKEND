<?php
// ----------------------------------------------------------------
// app/Enums/ProfessionEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum ProfessionEnum: string
{
    case Medecin    = 'medecin';
    case Dentiste   = 'dentiste';
    case Pharmacien = 'pharmacien';
    case SageFemme  = 'sage_femme';
    case Infirmier  = 'infirmier';
    case Autre      = 'autre';

    public function label(): string
    {
        return match($this) {
            self::Medecin    => 'Médecin',
            self::Dentiste   => 'Dentiste',
            self::Pharmacien => 'Pharmacien',
            self::SageFemme  => 'Sage-femme',
            self::Infirmier  => 'Infirmier(ère)',
            self::Autre      => 'Autre',
        };
    }

    public function necessiteSpecialite(): bool
    {
        return $this === self::Medecin;
    }
}
