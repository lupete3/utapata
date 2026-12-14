<?php

namespace App\Filament\Widgets;

use App\Enums\BusinessEventType;
use App\Filament\Widgets\Support\DashboardStats;
use App\Models\Business;
use App\Models\BusinessEvent;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

/**
 * Activité jour par jour : vues des fiches, clics de contact et nouvelles fiches.
 */
class ActivityChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Activité par jour';

    protected ?string $description = 'Vues des fiches, clics de contact (appel, WhatsApp, itinéraire) et fiches ajoutées.';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public ?string $filter = '30';

    /**
     * @return array<string, string>
     */
    protected function getFilters(): ?array
    {
        return [
            '7' => '7 derniers jours',
            '30' => '30 derniers jours',
            '90' => '90 derniers jours',
        ];
    }

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
     */
    protected function getData(): array
    {
        $days = in_array($this->filter, ['7', '30', '90'], true) ? (int) $this->filter : 30;

        $views = DashboardStats::dailyCounts(BusinessEvent::query()->where('type', BusinessEventType::View), $days);
        $clicks = DashboardStats::dailyCounts(BusinessEvent::query()->whereIn('type', BusinessEventType::clicks()), $days);
        $newBusinesses = DashboardStats::dailyCounts(Business::query(), $days);

        return [
            'datasets' => [
                [
                    'label' => 'Vues des fiches',
                    'data' => array_values($views),
                    'borderColor' => '#0e7490',
                    'backgroundColor' => 'rgba(14, 116, 144, 0.1)',
                    'fill' => true,
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Clics de contact',
                    'data' => array_values($clicks),
                    'borderColor' => '#059669',
                    'backgroundColor' => 'rgba(5, 150, 105, 0.1)',
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Nouvelles fiches',
                    'data' => array_values($newBusinesses),
                    'borderColor' => '#d97706',
                    'backgroundColor' => 'rgba(217, 119, 6, 0.1)',
                    'tension' => 0.3,
                ],
            ],
            'labels' => array_map(
                fn (string $date): string => Carbon::parse($date)->locale('fr')->translatedFormat('j M'),
                array_keys($views),
            ),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ];
    }
}
