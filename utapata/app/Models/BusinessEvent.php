<?php

namespace App\Models;

use App\Enums\BusinessEventType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/**
 * Une vue de fiche ou un clic de contact (appel, WhatsApp, itinéraire), pour les statistiques.
 * L'appareil n'est connu que par son empreinte anonyme ; aucune donnée personnelle n'est gardée.
 */
#[Fillable(['business_id', 'type', 'source', 'device_hash', 'created_at'])]
class BusinessEvent extends Model
{
    /**
     * Le même appareil qui rouvre la même fiche dans ce délai ne compte qu'une vue (même chose pour un clic).
     */
    public const DEDUPLICATION_MINUTES = 30;

    /**
     * Pages d'où peut venir un clic.
     */
    public const SOURCES = ['list', 'map', 'page'];

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BusinessEventType::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * Enregistre l'événement, sauf si le même appareil vient de faire la même chose sur la même fiche.
     */
    public static function record(Business $business, BusinessEventType $type, string $deviceHash, ?string $source = null): bool
    {
        $alreadyCounted = static::query()
            ->where('device_hash', $deviceHash)
            ->where('business_id', $business->id)
            ->where('type', $type)
            ->where('created_at', '>=', now()->subMinutes(self::DEDUPLICATION_MINUTES))
            ->exists();

        if ($alreadyCounted) {
            return false;
        }

        static::create([
            'business_id' => $business->id,
            'type' => $type,
            'source' => $source,
            'device_hash' => $deviceHash,
            'created_at' => now(),
        ]);

        return true;
    }

    /**
     * Ni les robots ni l'équipe (administrateurs et modérateurs qui vérifient une fiche) ne comptent comme des visiteurs.
     */
    public static function shouldCount(Request $request): bool
    {
        return ! static::isBot($request->userAgent()) && ! $request->user()?->canModerate();
    }

    /**
     * Les robots (moteurs de recherche, aperçus de liens) ne comptent pas comme des visiteurs.
     */
    public static function isBot(?string $userAgent): bool
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return true;
        }

        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|curl|wget|python|headless/i', $userAgent);
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
