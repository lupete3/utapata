<?php

namespace App\Filament\Resources\EditSuggestions;

use App\Filament\Resources\EditSuggestions\Pages\CreateEditSuggestion;
use App\Filament\Resources\EditSuggestions\Pages\EditEditSuggestion;
use App\Filament\Resources\EditSuggestions\Pages\ListEditSuggestions;
use App\Filament\Resources\EditSuggestions\Pages\ViewEditSuggestion;
use App\Filament\Resources\EditSuggestions\Schemas\EditSuggestionForm;
use App\Filament\Resources\EditSuggestions\Schemas\EditSuggestionInfolist;
use App\Filament\Resources\EditSuggestions\Tables\EditSuggestionsTable;
use App\Models\EditSuggestion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EditSuggestionResource extends Resource
{
    protected static ?string $model = EditSuggestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return EditSuggestionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EditSuggestionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EditSuggestionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEditSuggestions::route('/'),
            'create' => CreateEditSuggestion::route('/create'),
            'view' => ViewEditSuggestion::route('/{record}'),
            'edit' => EditEditSuggestion::route('/{record}/edit'),
        ];
    }
}
