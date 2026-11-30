<?php

namespace App\Filament\Resources\Cars\Tables;

use App\Models\Car;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CarsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('photo')->label('')
                    ->state(fn (Car $r) => $r->images[0] ?? null)
                    ->disk('public')->imageWidth(96)->imageHeight(64)->extraImgAttributes(['style' => 'object-fit:cover;border-radius:6px']),
                TextColumn::make('title')->label('Car')
                    ->state(fn (Car $r) => "{$r->year} {$r->make} {$r->model}")
                    ->description(fn (Car $r) => $r->variant)
                    ->searchable(['make', 'model', 'variant', 'registration'])
                    ->sortable(['make', 'model'])->weight('bold'),
                TextColumn::make('price')->money('GBP', divideBy: 1, decimalPlaces: 0)->sortable(),
                TextColumn::make('mileage')->numeric()->suffix(' mi')->sortable()->toggleable(),
                TextColumn::make('fuel_type')->label('Fuel')->toggleable(),
                TextColumn::make('transmission')->label('Transmission')->toggleable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Car::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'available' => 'success', 'reserved' => 'warning', 'sold' => 'gray', default => 'danger',
                    })->sortable(),
                ToggleColumn::make('is_featured')->label('Home page'),
                TextColumn::make('views')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Added')->date('d M Y')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Car::STATUSES),
                SelectFilter::make('make')->options(fn () => Car::query()->distinct()->orderBy('make')->pluck('make', 'make')->all()),
                SelectFilter::make('fuel_type')->label('Fuel')->options(Car::FUEL_TYPES),
                SelectFilter::make('transmission')->options(Car::TRANSMISSIONS),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('view')->label('View on website')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Car $r) => rtrim(config('app.frontend_url'), '/').'/showroom/'.$r->slug, true),
                    Action::make('reserve')->label('Mark reserved')->icon(Heroicon::OutlinedClock)
                        ->visible(fn (Car $r) => $r->status === 'available')
                        ->action(fn (Car $r) => $r->update(['status' => 'reserved'])),
                    Action::make('sold')->label('Mark sold')->icon(Heroicon::OutlinedCheckBadge)->color('success')
                        ->visible(fn (Car $r) => $r->status !== 'sold')->requiresConfirmation()
                        ->modalDescription('The car will be taken off the website.')
                        ->action(fn (Car $r) => $r->update(['status' => 'sold'])),
                    Action::make('relist')->label('Put back on sale')->icon(Heroicon::OutlinedArrowPath)
                        ->visible(fn (Car $r) => $r->status !== 'available')
                        ->action(fn (Car $r) => $r->update(['status' => 'available'])),
                    ReplicateAction::make()->label('Duplicate')
                        ->excludeAttributes(['slug', 'views', 'images', 'registration', 'sold_at'])
                        ->mutateRecordDataUsing(fn (array $data) => [...$data, 'status' => 'draft']),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markSold')->label('Mark sold')->icon(Heroicon::OutlinedCheckBadge)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'sold'])),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
