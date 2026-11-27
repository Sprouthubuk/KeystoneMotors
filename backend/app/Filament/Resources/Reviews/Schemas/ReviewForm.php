<?php

namespace App\Filament\Resources\Reviews\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReviewForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->label('Customer name')->required()->maxLength(80),
                Select::make('source')->options(['Google' => 'Google', 'Facebook' => 'Facebook', 'Direct' => 'Direct'])
                    ->default('Google')->required()->native(false),
                Select::make('rating')->options([5 => '★★★★★', 4 => '★★★★', 3 => '★★★'])->default(5)->required()->native(false),
                TextInput::make('context')->label('What they did')->placeholder('Bought a Ford Kuga')->maxLength(80),
                Textarea::make('body')->label('Review')->required()->rows(4)->maxLength(600)->columnSpanFull(),
                Toggle::make('is_published')->label('Show on website')->default(true),
            ]),
        ]);
    }
}
