<?php

namespace App\Filament\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Ouvre la fiche publique dans un nouvel onglet, pour la vérifier telle que les visiteurs la voient.
 * Absent pour une fiche masquée ou supprimée : sa page publique répond 404.
 */
class ViewOnSiteAction
{
    public static function make(): Action
    {
        return Action::make('viewOnSite')
            ->label('Voir sur le site')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->url(fn (Business $record): string => $record->publicUrl(), shouldOpenInNewTab: true)
            ->visible(fn (Business $record): bool => ! $record->trashed() && $record->status !== BusinessStatus::Hidden);
    }
}
