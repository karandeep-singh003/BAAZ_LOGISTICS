<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Models\Invoice;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Invoice')->icon('heroicon-o-receipt-percent')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('number')->weight('bold')->size('lg')->copyable(),
                TextEntry::make('customer.company_name')->label('Customer')->icon('heroicon-o-building-office'),
                TextEntry::make('status')->state(fn (Invoice $r) => $r->displayStatus()),
                TextEntry::make('period_from')->label('Period')->formatStateUsing(fn ($state, Invoice $r) => $r->period_from->format('d M').' – '.$r->period_to->format('d M Y')),
                TextEntry::make('issue_date')->date('d M Y'),
                TextEntry::make('due_date')->date('d M Y')->color(fn (Invoice $r) => $r->isOverdue() ? 'danger' : 'gray'),
            ]),
            Section::make('Amount')->icon('heroicon-o-banknotes')->schema([
                TextEntry::make('subtotal'),
                TextEntry::make('gst_amount')->label('GST'),
                TextEntry::make('total')->size('lg')->color('primary'),
                TextEntry::make('paid_at')->dateTime('d M Y, h:i A')->color('success'),
            ]),
            Section::make('Lines')->icon('heroicon-o-list-bullet')->columnSpanFull()->schema([
                RepeatableEntry::make('lines')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('description')->hiddenLabel()->columnSpan(2),
                    TextEntry::make('qty')->hiddenLabel()->prefix('× '),
                    TextEntry::make('amount')->hiddenLabel()->alignEnd(),
                ]),
            ]),
        ]);
    }
}
