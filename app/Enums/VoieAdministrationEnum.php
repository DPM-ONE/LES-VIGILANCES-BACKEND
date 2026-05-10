<?php
// ----------------------------------------------------------------
// app/Enums/VoieAdministrationEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum VoieAdministrationEnum: string
{
    case Orale           = 'orale';
    case Intraveineuse   = 'intraveineuse';
    case Intramusculaire = 'intramusculaire';
    case SousCutanee     = 'sous_cutanee';
    case Intradermique   = 'intradermique';
    case Topique         = 'topique';
    case Inhalee         = 'inhalee';
    case Rectale         = 'rectale';
    case Sublinguale     = 'sublinguale';
    case Nasale          = 'nasale';
    case Oculaire        = 'oculaire';
    case Auriculaire     = 'auriculaire';
    case Autre           = 'autre';

    public function label(): string
    {
        return match($this) {
            self::Orale           => 'Orale',
            self::Intraveineuse   => 'Intraveineuse (IV)',
            self::Intramusculaire => 'Intramusculaire (IM)',
            self::SousCutanee     => 'Sous-cutanée (SC)',
            self::Intradermique   => 'Intradermique (ID)',
            self::Topique         => 'Topique / Cutanée',
            self::Inhalee         => 'Inhalée',
            self::Rectale         => 'Rectale',
            self::Sublinguale     => 'Sublinguale',
            self::Nasale          => 'Nasale',
            self::Oculaire        => 'Oculaire',
            self::Auriculaire     => 'Auriculaire',
            self::Autre           => 'Autre',
        };
    }
}

