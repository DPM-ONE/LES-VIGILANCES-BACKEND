<?php
// ----------------------------------------------------------------
// app/Enums/TypePrescriptionEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum TypePrescriptionEnum: string
{
    case PrescriptionMedicale = 'prescription_medicale';
    case Automedication       = 'automedication';
    case ErreurMedicamenteuse = 'erreur_medicamenteuse';
    case ProduitDefectueux    = 'produit_defectueux';

    public function label(): string
    {
        return match($this) {
            self::PrescriptionMedicale => 'Prescription médicale',
            self::Automedication       => 'Automédication',
            self::ErreurMedicamenteuse => 'Erreur médicamenteuse',
            self::ProduitDefectueux    => 'Produit défectueux',
        };
    }
}
