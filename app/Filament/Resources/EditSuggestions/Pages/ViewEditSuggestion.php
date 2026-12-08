<?php

namespace App\Filament\Resources\EditSuggestions\Pages;

use App\Filament\Resources\EditSuggestions\EditSuggestionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEditSuggestion extends ViewRecord
{
    protected static string $resource = EditSuggestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
