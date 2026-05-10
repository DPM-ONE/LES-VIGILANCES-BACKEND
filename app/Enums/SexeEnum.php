<?php
// ----------------------------------------------------------------
// app/Enums/SexeEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum SexeEnum: string
{
    case Masculin    = 'M';
    case Feminin     = 'F';
    case Indetermine = 'indetermine';

    public function label(): string
    {
        return match($this) {
            self::Masculin    => 'Masculin',
            self::Feminin     => 'Féminin',
            self::Indetermine => 'Indéterminé',
        };
    }
}
