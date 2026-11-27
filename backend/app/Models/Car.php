<?php

namespace App\Models;

use App\Support\ImageVariants;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Car extends Model
{
    use SoftDeletes;

    public const FUEL_TYPES = [
        'Petrol' => 'Petrol',
        'Diesel' => 'Diesel',
        'Hybrid' => 'Hybrid',
        'Plug-in Hybrid' => 'Plug-in Hybrid',
        'Electric' => 'Electric',
    ];

    public const TRANSMISSIONS = [
        'Manual' => 'Manual',
        'Automatic' => 'Automatic',
    ];

    public const BODY_TYPES = [
        'Hatchback' => 'Hatchback',
        'Saloon' => 'Saloon',
        'Estate' => 'Estate',
        'SUV' => 'SUV',
        'Coupe' => 'Coupe',
        'Convertible' => 'Convertible',
        'MPV' => 'MPV',
        'Pickup' => 'Pickup',
        'Van' => 'Van',
    ];

    public const BADGES = [
        'Just arrived' => 'Just arrived',
        'Premium' => 'Premium',
        'Reduced' => 'Reduced',
        'Low mileage' => 'Low mileage',
        'One owner' => 'One owner',
    ];

    public const STATUSES = [
        'available' => 'For sale',
        'reserved' => 'Reserved',
        'sold' => 'Sold',
        'draft' => 'Draft (hidden)',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'images' => 'array',
            'is_featured' => 'boolean',
            'mot_expiry' => 'date',
            'sold_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Car $car) {
            if (blank($car->slug) || $car->isDirty(['make', 'model', 'variant', 'year'])) {
                $car->slug = static::uniqueSlug($car);
            }
            if ($car->isDirty('status')) {
                $car->sold_at = $car->status === 'sold' ? ($car->sold_at ?? now()) : null;
            }
        });

        static::saved(function (Car $car) {
            foreach ($car->images ?? [] as $path) {
                ImageVariants::make($path);
            }
        });
    }

    protected static function uniqueSlug(Car $car): string
    {
        $base = Str::slug(trim("{$car->year} {$car->make} {$car->model} {$car->variant}"));
        $slug = $base;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)->where('id', '!=', $car->id ?? 0)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /** Cars that appear on the public site (for sale + reserved). */
    public function scopePublic(Builder $q): Builder
    {
        return $q->whereIn('status', ['available', 'reserved']);
    }

    public function getTitleAttribute(): string
    {
        return "{$this->make} {$this->model}";
    }

    public function getFullTitleAttribute(): string
    {
        return trim("{$this->year} {$this->make} {$this->model} {$this->variant}");
    }
}
