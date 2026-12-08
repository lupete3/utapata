<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentProvider;
use App\Enums\ReviewStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('business_id')
                    ->relationship('business', 'name')
                    ->required(),
                Select::make('user_id')
                    ->relationship('user', 'name'),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('currency')
                    ->required()
                    ->default('USD'),
                TextInput::make('months')
                    ->required()
                    ->numeric()
                    ->default(1),
                Select::make('provider')
                    ->options(PaymentProvider::class)
                    ->required(),
                TextInput::make('transaction_reference'),
                TextInput::make('proof_path'),
                DatePicker::make('period_start'),
                DatePicker::make('period_end'),
                Select::make('status')
                    ->options(ReviewStatus::class)
                    ->default('pending')
                    ->required(),
                TextInput::make('reviewed_by')
                    ->numeric(),
                DateTimePicker::make('reviewed_at'),
            ]);
    }
}
