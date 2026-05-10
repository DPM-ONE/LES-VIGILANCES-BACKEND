<?php
// ----------------------------------------------------------------
// app/Enums/AgeUniteEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum AgeUniteEnum: string
{
    case Jours = 'jours';
    case Mois  = 'mois';
    case Ans   = 'ans';

    public function label(): string
    {
        return match($this) {
            self::Jours => 'Jours',
            self::Mois  => 'Mois',
            self::Ans   => 'Ans',
        };
    }
}