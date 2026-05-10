<?php
// ----------------------------------------------------------------
// app/Enums/StatutFicheEnum.php
// ----------------------------------------------------------------
namespace App\Enums;

enum StatutFicheEnum: string
{
    case Brouillon = 'brouillon';
    case Soumise   = 'soumise';
    case EnCours   = 'en_cours';
    case Validee   = 'validee';
    case Rejetee   = 'rejetee';
    case Archivee  = 'archivee';

    public function label(): string
    {
        return match($this) {
            self::Brouillon => 'Brouillon',
            self::Soumise   => 'Soumise',
            self::EnCours   => 'En cours de traitement',
            self::Validee   => 'Validée',
            self::Rejetee   => 'Rejetée',
            self::Archivee  => 'Archivée',
        };
    }

    /** Transitions autorisées depuis le statut courant */
    public function transitionsAutorisees(): array
    {
        return match($this) {
            self::Brouillon => [self::Soumise],
            self::Soumise   => [self::EnCours, self::Rejetee],
            self::EnCours   => [self::Validee, self::Rejetee],
            self::Validee   => [self::Archivee],
            self::Rejetee   => [self::Brouillon],
            self::Archivee  => [],
        };
    }

    public function estFinal(): bool
    {
        return in_array($this, [self::Archivee]);
    }
}