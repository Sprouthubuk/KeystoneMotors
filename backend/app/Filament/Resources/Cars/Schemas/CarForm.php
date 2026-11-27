<?php

namespace App\Filament\Resources\Cars\Schemas;

use App\Models\Car;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CarForm
{
    public const MAKES = ['Abarth', 'Alfa Romeo', 'Audi', 'BMW', 'Citroën', 'Cupra', 'Dacia', 'DS', 'Fiat', 'Ford', 'Honda', 'Hyundai', 'Jaguar', 'Jeep', 'Kia', 'Land Rover', 'Lexus', 'Mazda', 'Mercedes-Benz', 'MG', 'MINI', 'Mitsubishi', 'Nissan', 'Peugeot', 'Polestar', 'Porsche', 'Renault', 'SEAT', 'Skoda', 'Smart', 'SsangYong', 'Subaru', 'Suzuki', 'Tesla', 'Toyota', 'Vauxhall', 'Volkswagen', 'Volvo'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->schema([
                    Section::make('Photos')
                        ->description('Drag to reorder. The first photo is the main one shown in the showroom.')
                        ->schema([
                            FileUpload::make('images')->hiddenLabel()
                                ->image()->multiple()->reorderable()->appendFiles()
                                ->disk('public')->directory('cars')->visibility('public')
                                ->panelLayout('grid')->imageEditor()
                                ->maxFiles(40)->maxSize(12288)
                                ->imagePreviewHeight('140'),
                        ]),

                    Section::make('The car')->columns(3)->schema([
                        TextInput::make('make')->required()->datalist(self::MAKES)->maxLength(60),
                        TextInput::make('model')->required()->maxLength(60)->placeholder('Golf'),
                        TextInput::make('variant')->maxLength(120)->placeholder('1.5 TSI Life 5dr'),
                        TextInput::make('year')->required()->numeric()->minValue(1950)->maxValue(now()->year + 1),
                        TextInput::make('registration')->label('Reg (not shown on site)')->maxLength(10)
                            ->extraInputAttributes(['style' => 'text-transform:uppercase']),
                        TextInput::make('mileage')->required()->numeric()->minValue(0)->suffix('miles'),
                        Select::make('fuel_type')->required()->options(Car::FUEL_TYPES)->native(false),
                        Select::make('transmission')->required()->options(Car::TRANSMISSIONS)->native(false),
                        Select::make('body_type')->options(Car::BODY_TYPES)->native(false),
                        TextInput::make('colour')->maxLength(40),
                        TextInput::make('engine_size_cc')->label('Engine size')->numeric()->suffix('cc'),
                        TextInput::make('doors')->numeric()->minValue(1)->maxValue(6),
                        TextInput::make('seats')->numeric()->minValue(1)->maxValue(9),
                        TextInput::make('previous_owners')->numeric()->minValue(0)->maxValue(20),
                        TextInput::make('keys')->numeric()->minValue(0)->maxValue(5),
                    ]),

                    Section::make('Description')->schema([
                        RichEditor::make('description')->hiddenLabel()
                            ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link', 'undo', 'redo'])
                            ->placeholder('Condition, history, anything worth knowing…'),
                        TagsInput::make('features')->label('Key features')
                            ->placeholder('e.g. Heated seats — press Enter after each')
                            ->suggestions(['Apple CarPlay', 'Android Auto', 'Bluetooth', 'Cruise control', 'Adaptive cruise control', 'DAB radio', 'Heated seats', 'Heated steering wheel', 'Leather seats', 'Parking sensors', 'Reversing camera', '360° camera', 'Sat nav', 'Panoramic roof', 'Keyless entry', 'Climate control', 'LED headlights', 'Alloy wheels', 'Tow bar', 'Lane assist']),
                    ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->schema([
                    Section::make('Price & status')->schema([
                        TextInput::make('price')->required()->numeric()->prefix('£')->minValue(0),
                        TextInput::make('was_price')->label('Was price (optional)')->numeric()->prefix('£')
                            ->helperText('Shows the old price crossed out.'),
                        Select::make('status')->required()->options(Car::STATUSES)->default('available')->native(false),
                        Select::make('badge')->options(Car::BADGES)->placeholder('No badge')->native(false),
                        Toggle::make('is_featured')->label('Show on home page')
                            ->helperText('Featured cars appear first in "Latest arrivals".'),
                    ]),
                    Section::make('History')->schema([
                        DatePicker::make('mot_expiry')->label('MOT expiry')->native(false)->displayFormat('d M Y'),
                        Select::make('service_history')->options([
                            'Full service history' => 'Full service history',
                            'Full dealer history' => 'Full dealer history',
                            'Part service history' => 'Part service history',
                            'No service history' => 'No service history',
                        ])->native(false),
                        TextInput::make('road_tax')->label('Road tax')->placeholder('£190 / year'),
                    ]),
                    Section::make('Stats')->visibleOn('edit')->schema([
                        TextInput::make('views')->label('Page views')->disabled()->dehydrated(false),
                        TextInput::make('slug')->label('Web address')->disabled()->dehydrated(false)
                            ->prefix('/showroom/'),
                    ]),
                ]),
            ]);
    }
}
