<?php

namespace App\Filament\Widgets;

use App\Enums\BusinessEventType;
use App\Filament\Resources\Businesses\BusinessResource;
use App\Filament\Widgets\Support\DashboardStats;
use App\Models\Business;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Les fiches les plus consultées sur 30 jours, avec leurs clics de contact et leur taux de clic.
 */
class TopBusinessesTable extends TableWidget
{
    /**
     * Nombre de fiches affichées.
     */
    private const LIMIT = 10;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $since = DashboardStats::since(StatsOverview::PERIOD_DAYS);
        $inPeriod = fn (Builder $query, BusinessEventType ...$types): Builder => $query
            ->whereIn('type', $types)
            ->where('created_at', '>=', $since);

        return $table
            ->heading('Fiches les plus consultées (30 j)')
            ->description('Taux de clic = clics sur la page de la fiche ÷ vues de la fiche.')
            ->query(fn (): Builder => Business::query()
                ->publiclyVisible()
                ->with('commune')
                ->withCount([
                    'events as views_count' => fn (Builder $query): Builder => $inPeriod($query, BusinessEventType::View),
                    'events as calls_count' => fn (Builder $query): Builder => $inPeriod($query, BusinessEventType::Call),
                    'events as whatsapp_count' => fn (Builder $query): Builder => $inPeriod($query, BusinessEventType::Whatsapp),
                    'events as directions_count' => fn (Builder $query): Builder => $inPeriod($query, BusinessEventType::Directions),
                    'events as page_clicks_count' => fn (Builder $query): Builder => $inPeriod($query, ...BusinessEventType::clicks())->where('source', 'page'),
                ])
                ->orderByDesc('views_count')
                ->orderByDesc('calls_count')
                ->limit(self::LIMIT))
            ->paginated(false)
            ->recordUrl(fn (Business $record): string => BusinessResource::getUrl('view', ['record' => $record]))
            ->emptyStateHeading('Aucune vue enregistrée pour l’instant')
            ->emptyStateDescription('Les vues et les clics sont comptés depuis la mise en place des statistiques.')
            ->columns([
                TextColumn::make('name')
                    ->label('Pharmacie')
                    ->weight('bold')
                    ->description(fn (Business $record): string => $record->commune->name),
                TextColumn::make('views_count')
                    ->label('Vues')
                    ->alignEnd(),
                TextColumn::make('calls_count')
                    ->label('Appels')
                    ->alignEnd(),
                TextColumn::make('whatsapp_count')
                    ->label('WhatsApp')
                    ->alignEnd(),
                TextColumn::make('directions_count')
                    ->label('Itinéraires')
                    ->alignEnd(),
                TextColumn::make('click_rate')
                    ->label('Taux de clic')
                    ->state(fn (Business $record): string => DashboardStats::formatPercent(
                        DashboardStats::clickRate((int) $record->page_clicks_count, (int) $record->views_count)
                    ))
                    ->alignEnd(),
            ]);
    }
}
