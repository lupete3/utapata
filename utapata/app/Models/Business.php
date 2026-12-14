<?php

namespace App\Models;

use App\Enums\BusinessStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Fiche d'un commerce (une pharmacie au départ). Seuls le nom, la ville et la commune sont obligatoires.
 */
#[Fillable([
    'category_id', 'name', 'city', 'commune_id', 'quartier_id', 'avenue', 'landmark',
    'latitude', 'longitude', 'phone', 'whatsapp', 'email', 'opening_hours', 'description',
    'photo_path', 'status', 'owner_id', 'created_by', 'created_device_hash',
    'verified_by', 'verified_at', 'premium_until',
])]
class Business extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Rayon (en mètres) sous lequel deux fiches au nom proche sont considérées comme un doublon possible.
     */
    public const DUPLICATE_RADIUS_METERS = 50;

    /**
     * Rayon moyen de la Terre en mètres, pour la formule de Haversine.
     */
    public const EARTH_RADIUS_METERS = 6371000;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BusinessStatus::class,
            'opening_hours' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'verified_at' => 'datetime',
            'premium_until' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Business $business): void {
            $business->slug ??= static::uniqueSlug($business->name);
        });
    }

    /**
     * Génère un slug unique à partir du nom (« pharmacie-la-grace », « pharmacie-la-grace-2 »...).
     */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'commerce';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Fiches visibles par le public (non masquées).
     *
     * @param  Builder<Business>  $query
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereIn('status', [BusinessStatus::Unverified, BusinessStatus::Verified]);
    }

    /**
     * Fiches situées à moins de $meters mètres du point donné, avec la colonne calculée `distance_meters`.
     *
     * @param  Builder<Business>  $query
     */
    public function scopeWithinMeters(Builder $query, float $latitude, float $longitude, int $meters): void
    {
        $haversine = '(? * 2 * ASIN(SQRT(POWER(SIN(RADIANS(latitude - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(latitude)) * POWER(SIN(RADIANS(longitude - ?) / 2), 2))))';
        $bindings = [self::EARTH_RADIUS_METERS, $latitude, $latitude, $longitude];

        $query->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select('businesses.*')
            ->selectRaw("{$haversine} as distance_meters", $bindings)
            ->whereRaw("{$haversine} <= ?", [...$bindings, $meters])
            ->orderBy('distance_meters');
    }

    /**
     * Fiches existantes qui pourraient être la même que celle qu'on s'apprête à créer :
     * même catégorie, nom proche, et à moins de 50 m (ou même commune si pas de position GPS).
     *
     * @return Collection<int, Business>
     */
    public static function possibleDuplicates(int $categoryId, string $name, int $communeId, ?float $latitude, ?float $longitude): Collection
    {
        $query = static::query()->publiclyVisible()->where('category_id', $categoryId);

        if ($latitude !== null && $longitude !== null) {
            $query->withinMeters($latitude, $longitude, self::DUPLICATE_RADIUS_METERS);
        } else {
            $query->where('commune_id', $communeId);
        }

        $normalizedName = static::normalizeName($name);

        return $query->get()->filter(
            fn (Business $candidate): bool => static::namesLookAlike($normalizedName, static::normalizeName($candidate->name))
        )->values();
    }

    /**
     * Met le nom en minuscules sans accents ni mots génériques, pour comparer deux noms.
     */
    public static function normalizeName(string $name): string
    {
        $name = Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9 ]/', ' ')->squish()->toString();

        return trim(preg_replace('/\b(pharmacie|pharma|pharmacy|duka la dawa|la|le|les|de|du|des)\b/', '', $name) ?? '');
    }

    /**
     * Deux noms normalisés se ressemblent si l'un contient l'autre ou s'ils sont similaires à 80 %.
     */
    public static function namesLookAlike(string $first, string $second): bool
    {
        if ($first === '' || $second === '') {
            return $first === $second;
        }

        if (str_contains($first, $second) || str_contains($second, $first)) {
            return true;
        }

        similar_text($first, $second, $percent);

        return $percent >= 80;
    }

    public function isPremium(): bool
    {
        return $this->premium_until !== null && $this->premium_until->endOfDay()->isFuture();
    }

    /**
     * Adresse publique de la fiche (/fr/pharmacie/ibanda/pharmacie-la-grace), dans la langue courante.
     */
    public function publicUrl(?string $locale = null): string
    {
        return route('businesses.show', [
            'locale' => $locale ?? app()->getLocale(),
            'category' => $this->category->slug,
            'commune' => $this->commune->slug,
            'business' => $this->slug,
        ]);
    }

    /**
     * Numéro au format international sans espaces (243…) : un numéro local « 099… » devient « 24399… ».
     */
    public static function internationalNumber(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number) ?? '';

        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0') ? '243'.substr($digits, 1) : $digits;
    }

    /**
     * Lien d'appel téléphonique (null si pas de numéro).
     */
    public function telUrl(): ?string
    {
        $number = static::internationalNumber($this->phone);

        return $number === null ? null : "tel:+{$number}";
    }

    /**
     * Lien de discussion WhatsApp (null si pas de numéro WhatsApp).
     */
    public function whatsappUrl(): ?string
    {
        $number = static::internationalNumber($this->whatsapp);

        return $number === null ? null : "https://wa.me/{$number}";
    }

    /**
     * Lien d'itinéraire Google Maps vers la fiche (null si pas de position).
     */
    public function directionsUrl(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return "https://www.google.com/maps/dir/?api=1&destination={$this->latitude},{$this->longitude}";
    }

    /**
     * Lien geo: qui ouvre n'importe quelle appli de cartes sur Android (null si pas de position).
     */
    public function geoUri(): ?string
    {
        if ($this->latitude === null || $this->longitude === null) {
            return null;
        }

        return "geo:{$this->latitude},{$this->longitude}?q={$this->latitude},{$this->longitude}(".rawurlencode($this->name).')';
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Commune, $this>
     */
    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    /**
     * @return BelongsTo<Quartier, $this>
     */
    public function quartier(): BelongsTo
    {
        return $this->belongsTo(Quartier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Contribution, $this>
     */
    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    /**
     * Vues et clics de contact enregistrés pour les statistiques.
     *
     * @return HasMany<BusinessEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(BusinessEvent::class);
    }

    /**
     * @return HasMany<Report, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    /**
     * @return HasMany<EditSuggestion, $this>
     */
    public function editSuggestions(): HasMany
    {
        return $this->hasMany(EditSuggestion::class);
    }

    /**
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
