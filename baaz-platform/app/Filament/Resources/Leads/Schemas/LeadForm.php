<?php

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeadForm
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Proposal sent', 'won' => 'Won', 'lost' => 'Lost'];

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pipeline')->columnSpanFull()->columns(3)->schema([
                Select::make('status')->options(self::STATUSES)->required(),
                TextInput::make('assigned_to')->label('Owner'),
                Select::make('grade')->options(['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold']),
            ]),
            Section::make('Contact')->columnSpanFull()->columns(3)->schema([
                TextInput::make('reference')->disabled(),
                Select::make('type')->options(['rfq' => 'RFQ', 'quote' => 'Instant quote', 'contact' => 'Contact', 'callback' => 'Callback'])->required(),
                TextInput::make('name')->required(),
                TextInput::make('company'),
                TextInput::make('designation'),
                TextInput::make('email')->email(),
                TextInput::make('phone')->tel()->required(),
                TextInput::make('industry'),
                TextInput::make('service_code')->label('Service'),
            ]),
            Section::make('Requirement')->columnSpanFull()->columns(3)->schema([
                TagsInput::make('lanes')->columnSpan(3),
                TextInput::make('monthly_volume'),
                TextInput::make('frequency'),
                TextInput::make('timeline'),
                TextInput::make('weight_per_shipment')->numeric()->suffix('kg'),
                Textarea::make('message')->columnSpan(2)->rows(3),
            ]),
        ]);
    }
}
