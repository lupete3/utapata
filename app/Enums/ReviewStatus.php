<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Statut d'une demande revue par l'administration (signalement, modification, revendication, paiement).
 */
enum ReviewStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Libellé lisible en français.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Approved => 'Approuvé',
            self::Rejected => 'Rejeté',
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
