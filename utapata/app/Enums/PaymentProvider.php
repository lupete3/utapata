<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Moyen de paiement mobile money accepté pour le premium.
 */
enum PaymentProvider: string implements HasLabel
{
    case Mpesa = 'mpesa';
    case AirtelMoney = 'airtel_money';
    case OrangeMoney = 'orange_money';
    case Other = 'other';

    /**
     * Libellé lisible en français.
     */
    public function label(): string
    {
        return match ($this) {
            self::Mpesa => 'M-Pesa',
            self::AirtelMoney => 'Airtel Money',
            self::OrangeMoney => 'Orange Money',
            self::Other => 'Autre',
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
