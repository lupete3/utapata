<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Rôle d'un utilisateur dans l'application.
 */
enum UserRole: string implements HasLabel
{
    case Admin = 'admin';
    case Moderator = 'moderator';
    case Owner = 'owner';
    case Contributor = 'contributor';

    /**
     * Libellé lisible en français.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Moderator => 'Modérateur',
            self::Owner => 'Propriétaire',
            self::Contributor => 'Contributeur',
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
