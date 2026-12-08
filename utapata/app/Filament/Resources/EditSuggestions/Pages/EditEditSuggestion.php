<?php

namespace App\Filament\Resources\EditSuggestions\Pages;

use App\Filament\Resources\EditSuggestions\EditSuggestionResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEditSuggestion extends EditRecord
{
    protected static string $resource = EditSuggestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
