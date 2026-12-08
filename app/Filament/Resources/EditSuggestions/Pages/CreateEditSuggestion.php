<?php

namespace App\Filament\Resources\EditSuggestions\Pages;

use App\Filament\Resources\EditSuggestions\EditSuggestionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEditSuggestion extends CreateRecord
{
    protected static string $resource = EditSuggestionResource::class;
}
