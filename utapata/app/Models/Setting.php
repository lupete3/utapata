<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Réglage du site modifiable dans l'administration (une ligne par réglage).
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Numéro WhatsApp qui reçoit les avis et les plaintes des visiteurs.
     */
    public const SUPPORT_WHATSAPP = 'support_whatsapp';

    /**
     * Valeur enregistrée, ou la valeur par défaut si le réglage n'a jamais été enregistré.
     *
     * Une table absente donne aussi la valeur par défaut : en ligne, le code arrive avant la migration
     * et les pages publiques doivent continuer à s'afficher entre les deux.
     */
    public static function valueOf(string $key, ?string $default = null): ?string
    {
        try {
            $setting = static::query()->where('key', $key)->first();
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '42S02') {
                throw $exception;
            }

            return $default;
        }

        return $setting === null ? $default : $setting->value;
    }

    /**
     * Numéro WhatsApp des avis et plaintes (null si l'administrateur l'a vidé).
     */
    public static function supportWhatsapp(): ?string
    {
        return static::valueOf(self::SUPPORT_WHATSAPP, config('utapata.support_whatsapp'));
    }

    /**
     * Lien de discussion WhatsApp avec un message déjà écrit (null si pas de numéro).
     */
    public static function supportWhatsappUrl(string $message): ?string
    {
        $number = Business::internationalNumber(static::supportWhatsapp());

        return $number === null ? null : "https://wa.me/{$number}?text=".rawurlencode($message);
    }
}
