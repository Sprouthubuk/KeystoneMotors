<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CarData;
use App\Models\Car;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarController extends Controller
{
    /** GET /api/v1/cars — showroom list with filters, sorting and facets. */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate([
            'make' => ['nullable', 'string', 'max:60'],
            'transmission' => ['nullable', 'string', 'max:20'],
            'fuel_type' => ['nullable', 'string', 'max:30'],
            'body_type' => ['nullable', 'string', 'max:30'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'sort' => ['nullable', 'in:newest,price_asc,price_desc,mileage'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
            'featured' => ['nullable', 'boolean'],
        ]);

        $q = Car::query()->public()
            ->when($v['make'] ?? null, fn ($q, $x) => $q->where('make', $x))
            ->when($v['transmission'] ?? null, fn ($q, $x) => $q->where('transmission', $x))
            ->when($v['fuel_type'] ?? null, fn ($q, $x) => $x === 'Hybrid'
                ? $q->whereIn('fuel_type', ['Hybrid', 'Plug-in Hybrid'])
                : $q->where('fuel_type', $x))
            ->when($v['body_type'] ?? null, fn ($q, $x) => $q->where('body_type', $x))
            ->when($v['max_price'] ?? null, fn ($q, $x) => $q->where('price', '<=', $x))
            ->when($v['min_price'] ?? null, fn ($q, $x) => $q->where('price', '>=', $x));

        if ($request->boolean('featured')) {
            $q->orderByDesc('is_featured');
        }

        match ($v['sort'] ?? 'newest') {
            'price_asc' => $q->orderBy('price'),
            'price_desc' => $q->orderByDesc('price'),
            'mileage' => $q->orderBy('mileage'),
            default => $q->orderByRaw("CASE WHEN status = 'reserved' THEN 1 ELSE 0 END")->latest(),
        };

        $page = $q->paginate($v['per_page'] ?? 24)->withQueryString();

        return response()->json([
            'data' => CarData::collection($page->items()),
            'meta' => [
                'total' => $page->total(),
                'page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
            ],
            'facets' => $this->facets(),
        ])->setPublic()->setMaxAge(0)->setSharedMaxAge(30);
    }

    /** GET /api/v1/cars/{slug} */
    public function show(string $slug): JsonResponse
    {
        $car = Car::query()->public()->where('slug', $slug)->firstOrFail();
        Car::whereKey($car->id)->increment('views');

        // Closest in price, preferring the same body type. Sorted in PHP so it works the
        // same on MySQL (unsigned columns) and SQLite.
        $similar = Car::query()->public()->whereKeyNot($car->id)->latest()->limit(200)->get()
            ->sortBy(fn (Car $c) => [abs((int) $c->price - (int) $car->price), $c->body_type === $car->body_type ? 0 : 1])
            ->take(3)->values();

        return response()->json([
            'data' => (new CarData($car))->detailed(),
            'similar' => CarData::collection($similar),
        ]);
    }

    protected function facets(): array
    {
        $public = Car::query()->public();

        return [
            'makes' => (clone $public)->selectRaw('make, count(*) as count')->groupBy('make')->orderBy('make')->get()
                ->map(fn ($r) => ['value' => $r->make, 'count' => (int) $r->count]),
            'transmissions' => array_values(Car::TRANSMISSIONS),
            'fuel_types' => ['Petrol', 'Diesel', 'Hybrid', 'Electric'],
            'body_types' => (clone $public)->whereNotNull('body_type')->distinct()->orderBy('body_type')->pluck('body_type'),
            'price' => [
                'min' => (int) (clone $public)->min('price'),
                'max' => (int) (clone $public)->max('price'),
            ],
            'total' => (clone $public)->count(),
        ];
    }
}
