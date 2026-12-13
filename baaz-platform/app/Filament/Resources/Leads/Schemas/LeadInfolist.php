<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Models\Lead;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Enquiry')->icon('heroicon-o-inbox-arrow-down')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('reference')->weight('bold')->size('lg')->copyable(),
                TextEntry::make('type'),
                TextEntry::make('created_at')->label('Received')->since()->dateTimeTooltip(),
                TextEntry::make('status'),
                TextEntry::make('grade'),
                TextEntry::make('score')->suffix(' / 100')->weight('bold')->color(fn ($state) => $state >= 70 ? 'danger' : ($state >= 45 ? 'warning' : 'gray')),
                TextEntry::make('owner.name')->label('Owner')->icon('heroicon-o-user-circle'),
                TextEntry::make('next_follow_up_at')->label('Next follow-up')->dateTime('d M, h:i A')->color(fn ($state) => $state && $state->isPast() ? 'danger' : 'gray'),
                TextEntry::make('deal_value')->label('Expected monthly billing'),
            ]),
            Section::make('Contact')->icon('heroicon-o-identification')->schema([
                TextEntry::make('name')->weight('bold'),
                TextEntry::make('company')->icon('heroicon-o-building-office'),
                TextEntry::make('designation'),
                TextEntry::make('phone')->copyable()->icon('heroicon-o-phone'),
                TextEntry::make('email')->copyable()->icon('heroicon-o-envelope'),
            ]),
            Section::make('Requirement')->icon('heroicon-o-truck')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('service_code')->label('Service'),
                TextEntry::make('industry')->formatStateUsing(fn ($state) => ucwords(str_replace('-', ' ', (string) $state))),
                TextEntry::make('lanes')->formatStateUsing(fn ($state, Lead $r) => $r->lanes ? implode(', ', $r->lanes) : null)->columnSpan(1),
                TextEntry::make('monthly_volume')->suffix(' t / month'),
                TextEntry::make('frequency'),
                TextEntry::make('timeline'),
                TextEntry::make('weight_per_shipment')->suffix(' kg')->numeric(0),
                IconEntry::make('needs_temperature_control')->label('Temperature control')->boolean(),
                IconEntry::make('needs_insurance')->label('Insurance')->boolean(),
                TextEntry::make('message')->columnSpanFull(),
            ]),
            Section::make('Source')->icon('heroicon-o-megaphone')->schema([
                TextEntry::make('utm_source')->label('Source')->badge()->color('info'),
                TextEntry::make('utm_medium')->label('Medium'),
                TextEntry::make('utm_campaign')->label('Campaign'),
                TextEntry::make('landing_page'),
                TextEntry::make('locale')->label('Language')->formatStateUsing(fn ($state) => strtoupper((string) $state)),
            ]),
            Section::make('Activity')->icon('heroicon-o-chat-bubble-left-right')->columnSpanFull()->collapsible()->schema([
                RepeatableEntry::make('activities')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('happened_at')->hiddenLabel()->dateTime('d M, h:i A'),
                    TextEntry::make('type')->hiddenLabel()->badge(),
                    TextEntry::make('user.name')->hiddenLabel()->icon('heroicon-o-user'),
                    TextEntry::make('note')->hiddenLabel(),
                ]),
            ]),
        ]);
    }
}
