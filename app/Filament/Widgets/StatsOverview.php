<?php

namespace App\Filament\Widgets;

use App\Enums\BusinessEventType;
use App\Enums\BusinessStatus;
use App\Enums\ReviewStatus;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Widgets\Support\DashboardStats;
use App\Models\Business;
use App\Models\BusinessEvent;
use App\Models\Claim;
use App\Models\EditSuggestion;
use App\Models\Payment;
use App\Models\Report;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Chiffres clés en tête du tableau de bord : fiches, nouveautés, audience, clics et travail de modération.
 */
class StatsOverview extends StatsOverviewWidget
{
    /**
     * Période des chiffres d'audience, en jours.
     */
    public const PERIOD_DAYS = 30;

    /**
     * Nombre de jours tracés dans les petites courbes.
     */
    private const SPARKLINE_DAYS = 14;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = 3;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        return [
            $this->businessesStat(),
            $this->newBusinessesStat(),
            $this->verifiedStat(),
            $this->viewsStat(),
            $this->clicksStat(),
            $this->moderationStat(),
        ];
    }

    private function businessesStat(): Stat
    {
        $visible = Business::query()->publiclyVisible()->count();
        $thisWeek = Business::query()->publiclyVisible()->where('created_at', '>=', DashboardStats::since(7))->count();

        return Stat::make('Pharmacies en ligne', number_format($visible, 0, ',', ' '))
            ->description("+{$thisWeek} ces 7 derniers jours")
            ->descriptionIcon(Heroicon::ArrowTrendingUp)
            ->chart(array_values(DashboardStats::dailyCounts(Business::query()->publiclyVisible(), self::SPARKLINE_DAYS)))
            ->color('success');
    }

    private function newBusinessesStat(): Stat
    {
        $current = Business::query()->where('created_at', '>=', DashboardStats::since(self::PERIOD_DAYS))->count();
        $previous = Business::query()
            ->whereBetween('created_at', [DashboardStats::since(self::PERIOD_DAYS * 2), DashboardStats::since(self::PERIOD_DAYS)])
            ->count();

        $fromField = Business::query()
            ->where('created_at', '>=', DashboardStats::since(self::PERIOD_DAYS))
            ->where(fn ($query) => $query->whereNotNull('created_device_hash')->orWhereNotNull('created_by'))
            ->count();

        return Stat::make('Nouvelles fiches (30 j)', $current)
            ->description($this->comparison($current, $previous)." · {$fromField} ajoutées sur le terrain")
            ->descriptionIcon($current >= $previous ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->color($current >= $previous ? 'success' : 'warning');
    }

    private function verifiedStat(): Stat
    {
        $visible = Business::query()->publiclyVisible()->count();
        $verified = Business::query()->where('status', BusinessStatus::Verified)->count();
        $hidden = Business::query()->where('status', BusinessStatus::Hidden)->count();

        return Stat::make('Fiches vérifiées', $verified)
            ->description(DashboardStats::formatPercent(DashboardStats::clickRate($verified, $visible))." des fiches en ligne · {$hidden} masquée(s)")
            ->descriptionIcon(Heroicon::CheckBadge)
            ->color('info');
    }

    private function viewsStat(): Stat
    {
        $views = BusinessEvent::query()->where('type', BusinessEventType::View);
        $current = (clone $views)->where('created_at', '>=', DashboardStats::since(self::PERIOD_DAYS))->count();
        $previous = (clone $views)
            ->whereBetween('created_at', [DashboardStats::since(self::PERIOD_DAYS * 2), DashboardStats::since(self::PERIOD_DAYS)])
            ->count();
        $visitors = (clone $views)
            ->where('created_at', '>=', DashboardStats::since(self::PERIOD_DAYS))
            ->distinct()
            ->count('device_hash');

        return Stat::make('Vues des fiches (30 j)', number_format($current, 0, ',', ' '))
            ->description("{$visitors} visiteurs uniques · ".$this->comparison($current, $previous))
            ->descriptionIcon(Heroicon::Eye)
            ->chart(array_values(DashboardStats::dailyCounts(clone $views, self::SPARKLINE_DAYS)))
            ->color('primary');
    }

    private function clicksStat(): Stat
    {
        $since = DashboardStats::since(self::PERIOD_DAYS);
        $clicks = BusinessEvent::query()->whereIn('type', BusinessEventType::clicks());

        $total = (clone $clicks)->where('created_at', '>=', $since)->count();
        $byType = (clone $clicks)->where('created_at', '>=', $since)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');
        $fromPages = (clone $clicks)->where('created_at', '>=', $since)->where('source', 'page')->count();
        $views = BusinessEvent::query()->where('type', BusinessEventType::View)->where('created_at', '>=', $since)->count();

        $rate = DashboardStats::formatPercent(DashboardStats::clickRate($fromPages, $views));

        return Stat::make('Clics de contact (30 j)', number_format($total, 0, ',', ' '))
            ->description(sprintf(
                'Taux de clic des fiches : %s · %d appels, %d WhatsApp, %d itinéraires',
                $rate,
                $byType[BusinessEventType::Call->value] ?? 0,
                $byType[BusinessEventType::Whatsapp->value] ?? 0,
                $byType[BusinessEventType::Directions->value] ?? 0,
            ))
            ->descriptionIcon(Heroicon::CursorArrowRays)
            ->chart(array_values(DashboardStats::dailyCounts(clone $clicks, self::SPARKLINE_DAYS)))
            ->color('primary');
    }

    private function moderationStat(): Stat
    {
        $reports = Report::query()->where('status', ReviewStatus::Pending)->count();
        $claims = Claim::query()->where('status', ReviewStatus::Pending)->count();
        $suggestions = EditSuggestion::query()->where('status', ReviewStatus::Pending)->count();
        $payments = Payment::query()->where('status', ReviewStatus::Pending)->count();
        $total = $reports + $claims + $suggestions + $payments;

        return Stat::make('À modérer', $total)
            ->description("{$reports} signalements · {$suggestions} corrections · {$claims} revendications · {$payments} paiements")
            ->descriptionIcon($total > 0 ? Heroicon::ExclamationTriangle : Heroicon::CheckCircle)
            ->url($reports > 0 ? ReportResource::getUrl('index') : null)
            ->color($total > 0 ? 'warning' : 'success');
    }

    /**
     * « +12 % vs 30 j précédents », ou « nouveau » si la période précédente était vide.
     */
    private function comparison(int $current, int $previous): string
    {
        $change = DashboardStats::percentChange($current, $previous);

        if ($change === null) {
            return $current > 0 ? 'nouveau sur la période' : 'aucune activité';
        }

        return ($change >= 0 ? '+' : '')."{$change} % vs 30 j précédents";
    }
}
