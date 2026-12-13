<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getHeading(): string
    {
        $h = now()->hour;

        return ($h < 12 ? 'Good morning' : ($h < 17 ? 'Good afternoon' : 'Good evening')).', '.explode(' ', (string) auth()->user()?->name)[0];
    }

    public function getSubheading(): ?string
    {
        return now()->format('l, d F Y').' · live business overview';
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'xl' => 12];
    }
}
