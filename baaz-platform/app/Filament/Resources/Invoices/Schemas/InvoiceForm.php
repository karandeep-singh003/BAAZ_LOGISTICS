<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->required(),
                Select::make('customer_id')
                    ->relationship('customer', 'id')
                    ->required(),
                DatePicker::make('period_from')
                    ->required(),
                DatePicker::make('period_to')
                    ->required(),
                DatePicker::make('issue_date')
                    ->required(),
                DatePicker::make('due_date')
                    ->required(),
                \Filament\Forms\Components\Repeater::make('lines')->schema([TextInput::make('description')->required()->columnSpan(2), TextInput::make('sac')->default('996511'), TextInput::make('qty')->numeric(), TextInput::make('amount')->numeric()->prefix('₹')])->columns(5)->columnSpanFull()
                    ->required(),
                TextInput::make('subtotal')
                    ->required()
                    ->numeric(),
                TextInput::make('gst_amount')
                    ->required()
                    ->numeric(),
                TextInput::make('total')
                    ->required()
                    ->numeric(),
                TextInput::make('status')
                    ->required()
                    ->default('unpaid'),
                DateTimePicker::make('paid_at'),
            ]);
    }
}
