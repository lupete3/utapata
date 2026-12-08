<?php

namespace App\Filament\Resources\Businesses\Schemas;

use App\Enums\BusinessStatus;
use App\Models\Category;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BusinessForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identité')
                    ->columns(2)
                    ->schema([
                        Select::make('category_id')
                            ->label('Catégorie')
                            ->relationship('category', 'slug')
                            ->getOptionLabelFromRecordUsing(fn (Category $record): string => $record->translatedName())
                            ->default(fn (): ?int => Category::where('slug', 'pharmacie')->value('id'))
                            ->required(),
                        TextInput::make('name')
                            ->label('Nom')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Slug (URL)')
                            ->helperText('Laisser vide : il est généré à partir du nom.')
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('status')
                            ->label('Statut')
                            ->options(BusinessStatus::class)
                            ->default(BusinessStatus::Unverified)
                            ->required(),
                    ]),
                Section::make('Adresse')
                    ->columns(2)
                    ->schema([
                        TextInput::make('city')
                            ->label('Ville')
                            ->required()
                            ->default('Bukavu'),
                        Select::make('commune_id')
                            ->label('Commune')
                            ->relationship('commune', 'name')
                            ->live()
                            ->required(),
                        Select::make('quartier_id')
                            ->label('Quartier')
                            ->relationship('quartier', 'name', fn ($query, Get $get) => $query->where('commune_id', $get('commune_id'))),
                        TextInput::make('avenue')
                            ->label('Avenue'),
                        TextInput::make('landmark')
                            ->label('Repère')
                            ->placeholder('En face de…')
                            ->columnSpanFull(),
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90),
                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180),
                    ]),
                Section::make('Contact et horaires')
                    ->columns(2)
                    ->schema([
                        TextInput::make('phone')
                            ->label('Téléphone')
                            ->tel(),
                        TextInput::make('whatsapp')
                            ->label('WhatsApp')
                            ->tel(),
                        TextInput::make('email')
                            ->label('E-mail')
                            ->email(),
                        KeyValue::make('opening_hours')
                            ->label('Horaires')
                            ->keyLabel('Jour')
                            ->valueLabel('Heures')
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Gestion')
                    ->columns(2)
                    ->schema([
                        Select::make('owner_id')
                            ->label('Propriétaire')
                            ->relationship('owner', 'name')
                            ->searchable(),
                        DatePicker::make('premium_until')
                            ->label('Premium jusqu’au'),
                    ]),
            ]);
    }
}
