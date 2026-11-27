<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\Review;
use Illuminate\Database\Seeder;

/**
 * Example stock and reviews for local development ONLY.
 * php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $cars = [
            ['Land Rover', 'Range Rover Evoque', 'D180 R-Dynamic SE Auto', 2020, 44700, 'Diesel', 'Automatic', 'SUV', 24995, 'Premium', true],
            ['Ford', 'Kuga', '2.5 PHEV ST-Line Edition', 2021, 29100, 'Plug-in Hybrid', 'Automatic', 'SUV', 18995, 'Just arrived', true],
            ['Audi', 'A3 Sportback', '35 TFSI S line S tronic', 2020, 31800, 'Petrol', 'Automatic', 'Hatchback', 17250, null, true],
            ['Mercedes-Benz', 'A-Class', 'A200 AMG Line', 2019, 41200, 'Petrol', 'Automatic', 'Hatchback', 16495, null, true],
            ['BMW', '3 Series', '320d M Sport Saloon', 2019, 52300, 'Diesel', 'Automatic', 'Saloon', 15750, null, false],
            ['Toyota', 'Yaris', '1.5 Hybrid Design', 2021, 22600, 'Hybrid', 'Automatic', 'Hatchback', 14295, 'Low mileage', true],
            ['Kia', 'Sportage', '1.6 CRDi GT-Line', 2019, 48900, 'Diesel', 'Manual', 'SUV', 13995, null, false],
            ['Volkswagen', 'Golf', '1.5 TSI Life', 2020, 38400, 'Petrol', 'Manual', 'Hatchback', 13495, null, true],
            ['Ford', 'Fiesta', '1.0 EcoBoost ST-Line', 2020, 27300, 'Petrol', 'Manual', 'Hatchback', 10995, null, false],
        ];
        foreach ($cars as $i => [$make, $model, $variant, $year, $miles, $fuel, $box, $body, $price, $badge, $featured]) {
            Car::create([
                'make' => $make, 'model' => $model, 'variant' => $variant, 'year' => $year,
                'mileage' => $miles, 'fuel_type' => $fuel, 'transmission' => $box, 'body_type' => $body,
                'price' => $price, 'badge' => $badge, 'is_featured' => $featured,
                'status' => $i === 8 ? 'reserved' : 'available',
                'colour' => ['Black', 'Grey', 'White', 'Blue', 'Silver'][$i % 5],
                'doors' => 5, 'seats' => 5, 'previous_owners' => 1 + $i % 3, 'keys' => 2,
                'service_history' => 'Full service history', 'mot_expiry' => now()->addMonths(6 + $i),
                'description' => '<p>Example description for the demo site.</p>',
                'features' => ['Apple CarPlay', 'Parking sensors', 'Cruise control', 'DAB radio'],
                'created_at' => now()->subDays($i * 3),
            ]);
        }

        $reviews = [
            ['Really straightforward from start to finish. The car was exactly as described and Nick talked me through everything before I drove away.', 'Google', 'Bought a Ford Kuga'],
            ['Part exchanged my old car and got a fair price for it with no messing about. Would happily buy from Keystone again.', 'Facebook', 'Part exchange'],
            ['You can tell he knows cars properly. Honest about everything and the car has been spot on since.', 'Google', 'Bought an Audi A3'],
            ['Sold my car to Keystone, quick and easy, good price and no pressure at all.', 'Google', 'Sold their car'],
        ];
        foreach ($reviews as $i => [$body, $src, $ctx]) {
            Review::create(['name' => 'Example customer', 'source' => $src, 'body' => $body, 'context' => $ctx, 'sort_order' => $i]);
        }
    }
}
