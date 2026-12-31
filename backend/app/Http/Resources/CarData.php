<?php

namespace App\Http\Resources;

use App\Support\ImageVariants;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Car */
class CarData extends JsonResource
{
    /** Set true to include the full detail fields (single car page). */
    public bool $detailed = false;

    public function detailed(): static
    {
        $this->detailed = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $images = collect($this->images ?? [])->map(fn ($p) => ImageVariants::urls($p))->filter()->values();

        $base = [
            'id' => $this->id,
            'slug' => $this->slug,
            'make' => $this->make,
            'model' => $this->model,
            'variant' => $this->variant,
            'title' => "{$this->make} {$this->model}",
            'year' => $this->year,
            'mileage' => $this->mileage,
            'fuel_type' => $this->fuel_type,
            'transmission' => $this->transmission,
            'body_type' => $this->body_type,
            'price' => $this->price,
            'was_price' => $this->was_price,
            'badge' => match ($this->status) { 'reserved' => 'Reserved', 'sold' => 'Sold', default => $this->badge },
            'sold_at' => $this->status === 'sold' ? $this->sold_at?->toDateString() : null,
            'status' => $this->status,
            'image' => $images->first(),
            'image_count' => $images->count(),
        ];

        if (! $this->detailed) {
            return $base;
        }

        return $base + [
            'images' => $images,
            'colour' => $this->colour,
            'engine_size_cc' => $this->engine_size_cc,
            'doors' => $this->doors,
            'seats' => $this->seats,
            'previous_owners' => $this->previous_owners,
            'keys' => $this->keys,
            'mot_expiry' => $this->mot_expiry?->toDateString(),
            'service_history' => $this->service_history,
            'road_tax' => $this->road_tax,
            'description' => self::cleanHtml($this->description),
            'features' => $this->features ?? [],
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** Allow only simple formatting tags from the admin editor; drop scripts, styles and event attributes. */
    public static function cleanHtml(?string $html): ?string
    {
        if (blank($html)) {
            return null;
        }
        $html = strip_tags($html, '<p><br><strong><b><em><i><u><ul><ol><li><a><h3><h4>');
        $html = preg_replace('/\s(on\w+|style)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);

        return preg_replace('/href\s*=\s*(["\'])\s*javascript:[^"\']*\1/i', 'href="#"', $html);
    }
}
