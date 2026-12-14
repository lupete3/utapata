<?php

namespace App\Filament\Widgets\Support;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Calculs partagés par les widgets du tableau de bord : comptages par jour à l'heure de Bukavu,
 * évolutions et taux de clic.
 */
final class DashboardStats
{
    /**
     * Fuseau horaire des journées affichées (Bukavu, UTC+2, sans heure d'été).
     */
    public static function timezone(): string
    {
        return (string) config('utapata.timezone', 'Africa/Lubumbashi');
    }

    /**
     * Début du jour, à Bukavu, il y a $days jours (aujourd'hui compris), exprimé en UTC pour la base.
     */
    public static function since(int $days): Carbon
    {
        return now(self::timezone())->startOfDay()->subDays($days - 1)->utc();
    }

    /**
     * Nombre de lignes par jour sur les $days derniers jours, jours vides compris.
     *
     * @return array<string, int> date locale (Y-m-d) => nombre
     */
    public static function dailyCounts(Builder $query, int $days, string $column = 'created_at'): array
    {
        $offsetSeconds = now(self::timezone())->getOffset();

        $totals = (clone $query)
            ->where($column, '>=', self::since($days))
            ->selectRaw("DATE(DATE_ADD({$column}, INTERVAL ? SECOND)) as day, COUNT(*) as total", [$offsetSeconds])
            ->groupBy('day')
            ->pluck('total', 'day');

        $counts = [];
        $day = now(self::timezone())->startOfDay()->subDays($days - 1);

        for ($i = 0; $i < $days; $i++) {
            $key = $day->toDateString();
            $counts[$key] = (int) ($totals[$key] ?? 0);
            $day->addDay();
        }

        return $counts;
    }

    /**
     * Évolution en pourcentage entre deux périodes (null si la période précédente est vide).
     */
    public static function percentChange(int $current, int $previous): ?int
    {
        if ($previous === 0) {
            return null;
        }

        return (int) round(($current - $previous) / $previous * 100);
    }

    /**
     * Taux de clic en pourcentage, avec une décimale (null s'il n'y a eu aucune vue).
     */
    public static function clickRate(int $clicks, int $views): ?float
    {
        if ($views === 0) {
            return null;
        }

        return round($clicks / $views * 100, 1);
    }

    public static function formatPercent(?float $value): string
    {
        return $value === null ? '—' : number_format($value, 1, ',', ' ').' %';
    }
}
