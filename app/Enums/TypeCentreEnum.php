<?php
// ----------------------------------------------------------------
// app/Enums/TypeCentreEnum.php
// Utilisé dans : centres_sante + fiches_notification
// ----------------------------------------------------------------
namespace App\Enums;

enum TypeCentreEnum: string
{
    case Public        = 'public';
    case Prive         = 'prive';
    case CampagneMasse = 'campagne_masse';

    public function label(): string
    {
        return match($this) {
            self::Public        => 'Centre public',
            self::Prive         => 'Centre privé',
            self::CampagneMasse => 'Campagne de masse',
        };
    }
}
