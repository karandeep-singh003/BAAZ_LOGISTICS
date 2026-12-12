<?php

namespace App\Filament\Resources\Leaders\Schemas;

use App\Filament\Support\Fields;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LeaderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->columns(3)->schema([
                TextInput::make('name')->required(),
                TextInput::make('initials')->maxLength(4)->helperText('Shown until a photo is uploaded'),
                TextInput::make('linkedin')->url(),
                FileUpload::make('photo')->image()->disk('public')->directory('leaders')->imageEditor()->columnSpan(2),
                TextInput::make('sort')->numeric()->default(0),
                Toggle::make('is_board')->label('Board member'),
            ]),
            Fields::translated(['designation' => ['text', 'Designation'], 'bio' => ['textarea', 'Short bio']]),
        ]);
    }
}
