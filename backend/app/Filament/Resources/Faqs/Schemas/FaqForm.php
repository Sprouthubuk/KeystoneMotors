<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Models\Faq;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                Select::make('page')->options(Faq::PAGES)->default('warranty')->required()->native(false),
                TextInput::make('question')->required()->maxLength(200),
                Textarea::make('answer')->required()->rows(4),
                Toggle::make('is_published')->label('Show on website')->default(true),
            ]),
        ]);
    }
}
