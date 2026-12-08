<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Statut de publication d'une fiche.
 */
enum BusinessStatus: string implements HasLabel
{
    case Unverified = 'unverified';
    case Verified = 'verified';
    case Hidden = 'hidden';

    /**
     * Libellé lisible en français.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unverified => 'Non vérifiée',
            self::Verified => 'Vérifiée',
            self::Hidden => 'Masquée',
        };
    }

    /**
     * Libellé affiché par Filament.
     */
    public function getLabel(): string
    {
        return $this->label();
    }
}
