<?php
// ----------------------------------------------------------------
// app/Enums/StrategieVaccinaleEnum.php
// Spécifique aux fiches MAPI
// ----------------------------------------------------------------
namespace App\Enums;

enum StrategieVaccinaleEnum: string
{
    case Avancee = 'avancee';
    case Mobile  = 'mobile';
    case Fixe    = 'fixe';
    case Autre   = 'autre';

    public function label(): string
    {
        return match($this) {
            self::Avancee => 'Stratégie avancée',
            self::Mobile  => 'Stratégie mobile',
            self::Fixe    => 'Stratégie fixe',
            self::Autre   => 'Autre',
        };
    }
}