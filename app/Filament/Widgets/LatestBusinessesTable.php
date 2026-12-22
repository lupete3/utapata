<?php

namespace App\Filament\Widgets;

use App\Enums\BusinessStatus;
use App\Filament\Actions\ViewOnSiteAction;
use App\Filament\Resources\Businesses\BusinessResource;
use App\Models\Business;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Les dernières fiches ajoutées, pour suivre la collecte et repérer vite une fiche à vérifier.
 */
class LatestBusinessesTable extends TableWidget
{
    /**
     * Nombre de fiches affichées.
     */
    private const LIMIT = 8;

    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Dernières fiches ajoutées')
            ->query(fn (): Builder => Business::query()
                ->with(['category', 'commune'])
                ->latest()
                ->limit(self::LIMIT))
            ->paginated(false)
            ->recordUrl(fn (Business $record): string => BusinessResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('Pharmacie')
                    ->weight('bold')
                    ->description(fn (Business $record): string => $record->commune->name),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->color(fn (BusinessStatus $state): string => match ($state) {
                        BusinessStatus::Verified => 'success',
                        BusinessStatus::Unverified => 'warning',
                        BusinessStatus::Hidden => 'gray',
                    }),
                TextColumn::make('origin')
                    ->label('Origine')
                    ->state(fn (Business $record): string => $record->created_device_hash !== null || $record->created_by !== null ? 'Terrain' : 'Import'),
                TextColumn::make('created_at')
                    ->label('Ajoutée')
                    ->since()
                    ->dateTimeTooltip('d/m/Y H:i', timezone: 'Africa/Lubumbashi'),
            ])
            ->recordActions([
                ViewOnSiteAction::make()->iconButton()->tooltip('Voir sur le site'),
            ]);
    }
}
