<?php

namespace App\Filament;

use App\Models\Shipment;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * One place for how the admin panel presents data, so all 26 screens look consistent:
 * status-like fields become coloured badges, rupee fields are formatted ₹12,34,567,
 * empty values show "—", tables are striped, and "View" is a large pop-up card with an Edit button.
 */
class Look
{
    /** Field name => (value => Filament colour). Any field with one of these names becomes a badge. */
    private const BADGES = [
        'status' => [
            'delivered' => 'success', 'paid' => 'success', 'won' => 'success', 'resolved' => 'success', 'active' => 'success', 'sent' => 'success', 'live' => 'success', 'completed' => 'success', 'hired' => 'success', 'approved' => 'success',
            'exception' => 'danger', 'overdue' => 'danger', 'lost' => 'danger', 'failed' => 'danger', 'rejected' => 'danger', 'rto' => 'danger', 'cancelled' => 'danger',
            'out_for_delivery' => 'warning', 'unpaid' => 'warning', 'proposal' => 'warning', 'paused' => 'warning', 'in_progress' => 'warning', 'pending' => 'warning', 'processing' => 'warning', 'requested' => 'warning',
            'in_transit' => 'info', 'at_hub' => 'info', 'picked_up' => 'info', 'contacted' => 'info', 'qualified' => 'info', 'scheduled' => 'info', 'logged' => 'info', 'shortlisted' => 'info',
        ],
        'grade' => ['hot' => 'danger', 'warm' => 'warning', 'cold' => 'info'],
        'channel' => ['whatsapp' => 'success', 'sms' => 'info', 'email' => 'warning'],
        'type' => ['rfq' => 'primary', 'quote' => 'warning', 'contact' => 'info', 'callback' => 'success', 'hq' => 'danger', 'hub' => 'warning', 'branch' => 'gray'],
        'service_code' => [], 'booking_source' => [], 'driver' => [], 'category' => [], 'region' => [], 'role' => ['admin' => 'danger', 'staff' => 'warning', 'sales' => 'primary', 'marketing' => 'info', 'driver' => 'success'],
        'template' => [], 'gateway' => [], 'method' => [], 'purpose' => [], 'request_type' => [],
    ];

    private const MONEY = ['freight_amount', 'total', 'subtotal', 'gst_amount', 'amount', 'declared_value', 'credit_limit', 'budget', 'spend', 'deal_value', 'base_salary', 'min_charge'];

    private static function label(?string $state): string
    {
        return $state === null ? '—' : (Shipment::STATUSES[$state]['label'] ?? ucfirst(str_replace(['_', '-'], ' ', $state)));
    }

    public static function register(): void
    {
        Table::configureUsing(fn (Table $t) => $t->striped()->paginationPageOptions([10, 25, 50, 100])->defaultPaginationPageOption(25));

        TextColumn::configureUsing(function (TextColumn $c): void {
            $name = $c->getName();
            if (array_key_exists($name, self::BADGES)) {
                $map = self::BADGES[$name];
                $c->badge()->formatStateUsing(fn ($state) => is_string($state) ? self::label($state) : $state)->color(fn ($state) => $map[$state] ?? 'gray');
            } elseif (in_array($name, self::MONEY, true)) {
                $c->formatStateUsing(fn ($state) => $state === null ? '—' : inr($state))->alignEnd();
            }
        });

        TextEntry::configureUsing(function (TextEntry $e): void {
            $e->placeholder('—');
            $name = $e->getName();
            if (array_key_exists($name, self::BADGES)) {
                $map = self::BADGES[$name];
                $e->badge()->formatStateUsing(fn ($state) => is_string($state) ? self::label($state) : $state)->color(fn ($state) => $map[$state] ?? 'gray');
            } elseif (in_array($name, self::MONEY, true)) {
                $e->formatStateUsing(fn ($state) => $state === null ? '—' : inr($state))->weight('bold');
            } elseif (str_ends_with($name, '_at') || str_ends_with($name, '_on') || str_ends_with($name, '_date')) {
                $e->color('gray');
            }
        });

        ViewAction::configureUsing(fn (ViewAction $a) => $a
            ->modalWidth(Width::FiveExtraLarge)
            ->modalHeading(fn ($record) => self::title($record))
            ->modalDescription(fn ($record) => class_basename($record).' · updated '.$record?->updated_at?->diffForHumans())
            ->modalCancelActionLabel('Close')
            ->extraModalFooterActions(fn (ViewAction $action): array => [
                Action::make('openEdit')->label('Edit')->icon('heroicon-o-pencil-square')->color('warning')
                    ->visible(fn () => method_exists($action->getLivewire(), 'getResource') && $action->getLivewire()::getResource()::hasPage('edit') && $action->getLivewire()::getResource()::canEdit($action->getRecord()))
                    ->url(fn () => $action->getLivewire()::getResource()::getUrl('edit', ['record' => $action->getRecord()])),
            ]));
    }

    private static function title($record): string
    {
        foreach (['awb', 'number', 'reference', 'code', 'name', 'company_name', 'title', 'key', 'slug', 'recipient'] as $f) {
            $v = $record?->{$f} ?? null;
            if (is_string($v) && $v !== '') {
                return $v;
            }
            if (is_array($v)) {
                return (string) ($v['en'] ?? reset($v));
            }
        }

        return class_basename($record).' #'.$record?->getKey();
    }
}
