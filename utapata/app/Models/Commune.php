<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Commune de la ville (Ibanda, Kadutu, Bagira pour Bukavu).
 */
#[Fillable(['city', 'name', 'slug'])]
class Commune extends Model
{
    use HasFactory;

    /**
     * @return HasMany<Quartier, $this>
     */
    public function quartiers(): HasMany
    {
        return $this->hasMany(Quartier::class);
    }

    /**
     * @return HasMany<Business, $this>
     */
    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class);
    }
}
