<?php
// ----------------------------------------------------------------
// app/Enums/DelaiUniteEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum DelaiUniteEnum: string
{
    case Heures = 'heures';
    case Jours  = 'jours';
    case Mois   = 'mois';

    public function label(): string
    {
        return match($this) {
            self::Heures => 'Heure(s)',
            self::Jours  => 'Jour(s)',
            self::Mois   => 'Mois',
        };
    }
}