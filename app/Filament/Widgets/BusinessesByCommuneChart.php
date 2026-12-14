<?php

namespace App\Filament\Widgets;

use App\Models\Commune;
use Filament\Widgets\ChartWidget;

/**
 * Nombre de fiches en ligne par commune, pour voir où la collecte doit continuer.
 */
class BusinessesByCommuneChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Pharmacies par commune';

    protected ?string $description = 'Fiches en ligne (vérifiées ou non).';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
     */
    protected function getData(): array
    {
        $communes = Commune::query()
            ->withCount(['businesses' => fn ($query) => $query->publiclyVisible()])
            ->orderByDesc('businesses_count')
            ->orderBy('name')
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Pharmacies',
                    'data' => $communes->pluck('businesses_count')->all(),
                    'backgroundColor' => '#0e7490',
                    'borderRadius' => 4,
                ],
            ],
            'labels' => $communes->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'scales' => [
                'x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => [
                'legend' => ['display' => false],
            ],
        ];
    }
}
