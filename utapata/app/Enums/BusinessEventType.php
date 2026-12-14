<?php

namespace App\Enums;

/**
 * Ce qu'un visiteur a fait avec une fiche : l'ouvrir, ou cliquer sur un moyen de contact.
 * Sert aux statistiques du tableau de bord (vues, clics, taux de clic).
 */
enum BusinessEventType: string
{
    case View = 'view';
    case Call = 'call';
    case Whatsapp = 'whatsapp';
    case Directions = 'directions';

    /**
     * Les clics de contact (tout sauf l'ouverture de la fiche).
     *
     * @return list<self>
     */
    public static function clicks(): array
    {
        return [self::Call, self::Whatsapp, self::Directions];
    }

    public function label(): string
    {
        return match ($this) {
            self::View => 'Vue de la fiche',
            self::Call => 'Appel',
            self::Whatsapp => 'WhatsApp',
            self::Directions => 'Itinéraire',
        };
    }
}
