<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Shipment;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Account')->icon('heroicon-o-building-office-2')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('company_name')->weight('bold')->size('lg')->columnSpan(2),
                TextEntry::make('code')->copyable(),
                TextEntry::make('gstin')->label('GSTIN')->fontFamily('mono')->copyable(),
                TextEntry::make('industry.title')->label('Industry'),
                TextEntry::make('status'),
                TextEntry::make('account_manager')->icon('heroicon-o-user-circle'),
                TextEntry::make('credit_days')->suffix(' days'),
                TextEntry::make('credit_limit'),
            ]),
            Section::make('Last 90 days')->icon('heroicon-o-chart-bar')->schema([
                TextEntry::make('shipments_90')->label('Shipments')->state(fn (Customer $r) => Shipment::where('customer_id', $r->id)->where('booked_at', '>=', now()->subDays(90))->count())->size('lg')->weight('bold'),
                TextEntry::make('freight_90')->label('Freight')->state(fn (Customer $r) => inr(Shipment::where('customer_id', $r->id)->where('booked_at', '>=', now()->subDays(90))->sum('freight_amount')))->size('lg')->weight('bold')->color('success'),
                TextEntry::make('due')->label('Outstanding')->state(fn (Customer $r) => inr(Invoice::where('customer_id', $r->id)->where('status', '!=', 'paid')->sum('total')))->color('danger'),
            ]),
            Section::make('Billing contact')->icon('heroicon-o-identification')->columnSpan(2)->columns(2)->schema([
                TextEntry::make('contact_name')->weight('bold'),
                TextEntry::make('phone')->copyable()->icon('heroicon-o-phone'),
                TextEntry::make('email')->copyable()->icon('heroicon-o-envelope'),
                TextEntry::make('billing_address')->formatStateUsing(fn ($state, Customer $r) => "$r->billing_address, $r->city, $r->state $r->pincode"),
            ]),
            Section::make('Record')->icon('heroicon-o-clock')->schema([
                TextEntry::make('created_at')->label('Customer since')->date('d M Y'),
                TextEntry::make('updated_at')->since(),
            ]),
        ]);
    }
}
