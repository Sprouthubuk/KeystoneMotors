<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestEnquiries extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Latest enquiries';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Enquiry::query()->with('car')->latest()->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('created_at')->label('Received')->since(),
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => Enquiry::TYPES[$state] ?? $state),
                TextColumn::make('name')->weight('bold'),
                TextColumn::make('phone'),
                TextColumn::make('about')->state(fn (Enquiry $r) => $r->car?->full_title ?? ($r->details['registration'] ?? $r->subject))->limit(40),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Enquiry::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'new' => 'warning', 'contacted' => 'info', default => 'gray' }),
            ])
            ->recordUrl(fn (Enquiry $r) => EnquiryResource::getUrl('edit', ['record' => $r]))
            ->headerActions([
                Action::make('all')->label('View all')->url(EnquiryResource::getUrl('index'))->link(),
            ]);
    }
}
