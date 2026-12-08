<?php

namespace App\Models;

use App\Enums\BusinessStatus;
use App\Enums\ReportReason;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Signalement d'un problème sur une fiche. Trois signalements « fermée » ou « n'existe pas »
 * venant d'appareils différents masquent automatiquement une fiche non gérée par son propriétaire.
 */
#[Fillable(['business_id', 'user_id', 'device_hash', 'reason', 'comment', 'status', 'reviewed_by', 'reviewed_at'])]
class Report extends Model
{
    use HasFactory;

    /**
     * Nombre de signalements distincts qui masquent automatiquement une fiche.
     */
    public const AUTO_HIDE_THRESHOLD = 3;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Report $report): void {
            $report->hideBusinessIfThresholdReached();
        });
    }

    /**
     * @return list<ReportReason>
     */
    public static function autoHideReasons(): array
    {
        return [ReportReason::PermanentlyClosed, ReportReason::DoesNotExist];
    }

    /**
     * Masque la fiche si elle a atteint le seuil de signalements graves, sauf si son propriétaire la gère.
     */
    public function hideBusinessIfThresholdReached(): void
    {
        $business = $this->business;

        if ($business === null || $business->owner_id !== null || $business->status === BusinessStatus::Hidden) {
            return;
        }

        $distinctReporters = static::query()
            ->where('business_id', $business->id)
            ->where('status', ReviewStatus::Pending)
            ->whereIn('reason', static::autoHideReasons())
            ->get(['user_id', 'device_hash'])
            ->map(fn (Report $report): string => $report->user_id !== null ? "user:{$report->user_id}" : "device:{$report->device_hash}")
            ->unique()
            ->count();

        if ($distinctReporters >= self::AUTO_HIDE_THRESHOLD) {
            $business->update(['status' => BusinessStatus::Hidden]);
        }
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
