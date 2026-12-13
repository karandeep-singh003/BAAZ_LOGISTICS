<?php

namespace App\Filament\Concerns;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * List pages: "View" (and clicking a row) opens the record as a large pop-up card instead of a new page.
 * The card's footer has an Edit button that opens the normal edit form (for those allowed to edit).
 * Cards whose infolist is a flat list of fields are grouped automatically into tidy sections.
 */
trait OpensRecordsInModal
{
    private const STATUS_FIELDS = ['status', 'grade', 'type', 'channel', 'role', 'category', 'driver', 'template', 'gateway', 'method', 'purpose', 'request_type', 'service_code', 'region'];

    private const MONEY_HINTS = ['amount', 'total', 'price', 'rate', 'value', 'budget', 'spend', 'salary', 'charge', 'score', 'count', 'sort', 'capacity', 'tonnes', 'openings', 'year', 'version'];

    /** Clicking a row opens the pop-up card (the "view" action) instead of navigating to a page. */
    protected function makeTable(): Table
    {
        return parent::makeTable()->recordUrl(fn () => null);
    }

    public function getDefaultActionUrl(Action $action): ?string
    {
        return $action instanceof ViewAction ? null : parent::getDefaultActionUrl($action);
    }

    public function getDefaultActionSchemaResolver(Action $action): ?Closure
    {
        if ($action instanceof ViewAction) {
            return fn (Schema $schema): Schema => $this->arrangeCard($this->infolist($this->form($schema->hasCustomColumns() ? $schema : $schema->columns(3))));
        }

        return parent::getDefaultActionSchemaResolver($action);
    }

    /** Flat infolist -> Details / Status & numbers / Yes-no / Dates sections. Hand-designed cards are left alone. */
    protected function arrangeCard(Schema $schema): Schema
    {
        $components = $schema->getComponents(withActions: false, withHidden: true);
        if (! $components || collect($components)->contains(fn ($c) => $c instanceof Section)) {
            return $schema;
        }

        $groups = ['main' => [], 'status' => [], 'flags' => [], 'dates' => [], 'long' => []];
        foreach ($components as $c) {
            $name = method_exists($c, 'getName') ? $c->getName() : '';
            $groups[match (true) {
                $c instanceof IconEntry => 'flags',
                $c instanceof RepeatableEntry, $c instanceof ImageEntry => 'long',
                preg_match('/(_at|_on|_date|_until|_from|_to)$/', $name) === 1 => 'dates',
                in_array($name, self::STATUS_FIELDS, true) || str_contains($name, 'status') => 'status',
                collect(self::MONEY_HINTS)->contains(fn ($h) => str_contains($name, $h)) => 'status',
                in_array($name, ['body', 'description', 'message', 'bio', 'payload', 'notes', 'summary', 'details', 'error', 'intro', 'content', 'text', 'address', 'cover_letter'], true) => 'long',
                default => 'main',
            }][] = $c;
        }

        $sections = [];
        if ($groups['main']) {
            $sections[] = Section::make('Details')->icon('heroicon-o-identification')->columns(2)->columnSpan($groups['status'] ? 2 : 'full')->schema($groups['main']);
        }
        if ($groups['status']) {
            $sections[] = Section::make('Status & numbers')->icon('heroicon-o-chart-bar')->columnSpan($groups['main'] ? 1 : 'full')->schema($groups['status']);
        }
        if ($groups['long']) {
            $sections[] = Section::make('Content')->icon('heroicon-o-document-text')->columnSpanFull()->collapsible()->schema($groups['long']);
        }
        if ($groups['flags']) {
            $sections[] = Section::make('Yes / no')->icon('heroicon-o-check-circle')->columns(min(4, count($groups['flags'])))->columnSpan($groups['dates'] ? 1 : 'full')->schema($groups['flags']);
        }
        if ($groups['dates']) {
            $sections[] = Section::make('Dates')->icon('heroicon-o-calendar-days')->columns(min(3, count($groups['dates'])))->columnSpan($groups['flags'] ? 2 : 'full')->schema($groups['dates']);
        }

        return $schema->columns(3)->components($sections);
    }
}
