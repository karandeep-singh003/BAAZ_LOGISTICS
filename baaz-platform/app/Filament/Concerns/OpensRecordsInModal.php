<?php

namespace App\Filament\Concerns;

use Closure;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Schemas\Schema;

/**
 * List pages: "View" (and clicking a row) opens the record as a large pop-up card instead of a new page.
 * The card's footer has an Edit button that opens the normal edit form (for those allowed to edit).
 */
trait OpensRecordsInModal
{
    public function getDefaultActionUrl(Action $action): ?string
    {
        return $action instanceof ViewAction ? null : parent::getDefaultActionUrl($action);
    }

    public function getDefaultActionSchemaResolver(Action $action): ?Closure
    {
        if ($action instanceof ViewAction) {
            return fn (Schema $schema): Schema => $this->infolist($this->form($schema->hasCustomColumns() ? $schema : $schema->columns(3)));
        }

        return parent::getDefaultActionSchemaResolver($action);
    }
}
