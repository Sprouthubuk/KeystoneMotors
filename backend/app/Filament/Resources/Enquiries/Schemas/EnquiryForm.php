<?php

namespace App\Filament\Resources\Enquiries\Schemas;

use App\Models\Enquiry;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EnquiryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('From the customer')->columns(2)->schema([
                        TextInput::make('name')->disabled(),
                        Select::make('type')->options(Enquiry::TYPES)->disabled(),
                        TextInput::make('phone')->disabled(),
                        TextInput::make('email')->disabled(),
                        Select::make('car_id')->label('Car')->relationship('car', 'slug')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->full_title)
                            ->disabled()->visible(fn ($record) => $record?->car_id),
                        Textarea::make('message')->disabled()->rows(5)->columnSpanFull(),
                        KeyValue::make('details')->label('Car details')->disabled()->columnSpanFull()
                            ->keyLabel('Field')->valueLabel('Answer')
                            ->visible(fn ($record) => ! empty($record?->details)),
                        FileUpload::make('photos')->label('Photos sent')->multiple()->disk('public')
                            ->image()->disabled()->downloadable()->openable()->panelLayout('grid')
                            ->columnSpanFull()->visible(fn ($record) => ! empty($record?->photos)),
                    ]),
                ]),
                Group::make()->schema([
                    Section::make('Follow-up')->schema([
                        Select::make('status')->options(Enquiry::STATUSES)->required()->native(false),
                        Textarea::make('notes')->label('Your notes')->rows(6)
                            ->placeholder('Only you can see these'),
                    ]),
                ]),
            ]);
    }
}
