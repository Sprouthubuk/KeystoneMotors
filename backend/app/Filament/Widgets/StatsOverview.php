<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Cars\CarResource;
use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Car;
use App\Models\Enquiry;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $forSale = Car::where('status', 'available');
        $stockValue = (clone $forSale)->sum('price');

        return [
            Stat::make('Cars for sale', (clone $forSale)->count())
                ->description('£'.number_format($stockValue).' of stock')
                ->descriptionIcon('heroicon-m-truck')
                ->url(CarResource::getUrl('index')),
            Stat::make('Reserved', Car::where('status', 'reserved')->count())
                ->descriptionIcon('heroicon-m-clock')
                ->description('Waiting to complete'),
            Stat::make('Sold this month', Car::where('status', 'sold')->where('sold_at', '>=', now()->startOfMonth())->count())
                ->description(Car::where('status', 'sold')->where('sold_at', '>=', now()->startOfYear())->count().' this year')
                ->descriptionIcon('heroicon-m-check-badge')->color('success'),
            Stat::make('New enquiries', Enquiry::where('status', 'new')->count())
                ->description(Enquiry::where('created_at', '>=', now()->subDays(7))->count().' in the last 7 days')
                ->descriptionIcon('heroicon-m-inbox-arrow-down')->color('warning')
                ->url(EnquiryResource::getUrl('index')),
        ];
    }
}
