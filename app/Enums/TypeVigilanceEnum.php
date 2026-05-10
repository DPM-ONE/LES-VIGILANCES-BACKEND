<?php
// ----------------------------------------------------------------
// app/Enums/TypeVigilanceEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum TypeVigilanceEnum: string
{
    case EIM  = 'EIM';
    case MAPI = 'MAPI';

    public function label(): string
    {
        return match($this) {
            self::EIM  => 'Effet Indésirable Médicament',
            self::MAPI => 'Manifestation Post-vaccinale Indésirable',
        };
    }
}