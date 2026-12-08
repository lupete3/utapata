<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Paiement manuel d'un abonnement premium (2 $/mois) par mobile money, validé par l'admin à partir d'une preuve.
 */
#[Fillable([
    'business_id', 'user_id', 'amount', 'currency', 'months', 'provider', 'transaction_reference',
    'proof_path', 'period_start', 'period_end', 'status', 'reviewed_by', 'reviewed_at',
])]
class Payment extends Model
{
    use HasFactory;

    /**
     * Prix mensuel de la fiche premium, en dollars.
     */
    public const MONTHLY_PRICE_USD = 2;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'provider' => PaymentProvider::class,
            'status' => ReviewStatus::class,
            'period_start' => 'date',
            'period_end' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Business, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
