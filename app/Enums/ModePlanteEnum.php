<?php
// ----------------------------------------------------------------
// app/Enums/ModePlanteEnum.php
// Mode de préparation des plantes médicinales
// ----------------------------------------------------------------
namespace App\Enums;

enum ModePlanteEnum: string
{
    case Infusion   = 'infusion';
    case Decoction  = 'decoction';
    case Maceration = 'maceration';
    case Autre      = 'autre';

    public function label(): string
    {
        return match($this) {
            self::Infusion   => 'Infusion',
            self::Decoction  => 'Décoction',
            self::Maceration => 'Macération',
            self::Autre      => 'Autre',
        };
    }
}