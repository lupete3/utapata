<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Motif d'un signalement, sur le modèle de Google Maps.
 */
enum ReportReason: string implements HasLabel
{
    case PermanentlyClosed = 'permanently_closed';
    case WrongLocation = 'wrong_location';
    case DoesNotExist = 'does_not_exist';
    case Duplicate = 'duplicate';
    case WrongInformation = 'wrong_information';
    case Inappropriate = 'inappropriate';

    /**
     * Libellé lisible en français.
     */
    public function label(): string
    {
        return match ($this) {
            self::PermanentlyClosed => 'Fermée définitivement',
            self::WrongLocation => 'Mauvais emplacement',
            self::DoesNotExist => "N'existe pas",
            self::Duplicate => 'Doublon',
            self::WrongInformation => 'Informations fausses',
            self::Inappropriate => 'Contenu inapproprié',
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
