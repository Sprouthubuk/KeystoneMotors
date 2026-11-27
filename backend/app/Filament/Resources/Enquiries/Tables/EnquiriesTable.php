<?php

namespace App\Filament\Resources\Enquiries\Tables;

use App\Models\Enquiry;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class EnquiriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('60s')
            ->columns([
                TextColumn::make('created_at')->label('Received')->since()->sortable()
                    ->tooltip(fn (Enquiry $r) => $r->created_at->format('d M Y, H:i')),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Enquiry::TYPES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'vehicle' => 'info', 'valuation' => 'warning', default => 'gray' }),
                TextColumn::make('name')->searchable()->weight('bold'),
                TextColumn::make('phone')->searchable()->url(fn (Enquiry $r) => $r->phone ? 'tel:'.$r->phone : null),
                TextColumn::make('email')->searchable()->toggleable()->url(fn (Enquiry $r) => $r->email ? 'mailto:'.$r->email : null),
                TextColumn::make('about')->label('About')
                    ->state(fn (Enquiry $r) => $r->car?->full_title ?? ($r->details['registration'] ?? $r->subject))
                    ->limit(40),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Enquiry::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'new' => 'warning', 'contacted' => 'info', default => 'gray' }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Enquiry::STATUSES),
                SelectFilter::make('type')->options(Enquiry::TYPES),
            ])
            ->recordActions([
                EditAction::make()->label('Open'),
                Action::make('contacted')->label('Mark contacted')->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (Enquiry $r) => $r->status === 'new')
                    ->action(fn (Enquiry $r) => $r->update(['status' => 'contacted'])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('close')->label('Mark closed')->icon(Heroicon::OutlinedArchiveBox)
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'closed'])),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
