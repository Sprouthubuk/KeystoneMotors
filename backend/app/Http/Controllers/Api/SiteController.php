<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CarData;
use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Models\Faq;
use App\Models\Review;
use App\Models\Setting;
use App\Support\ImageVariants;
use Illuminate\Http\JsonResponse;

class SiteController extends Controller
{
    /** GET /api/v1/site — everything the layout and content pages need. */
    public function __invoke(): JsonResponse
    {
        $s = Setting::allValues();

        foreach (['home.hero_image', 'home.why_image', 'about.image', 'seo.og_image'] as $key) {
            [$g, $k] = explode('.', $key);
            if (! empty($s[$g][$k])) {
                ImageVariants::make($s[$g][$k]);
            }
            $s[$g][$k] = ImageVariants::urls($s[$g][$k] ?? null);
        }
        unset($s['notifications']);

        $b = $s['business'];
        $s['business']['address_full'] = collect([$b['address_line_1'], $b['address_line_2'], $b['town'], $b['county'], $b['postcode']])->filter()->implode(', ');
        $s['business']['phone_href'] = $b['phone'] ? 'tel:'.preg_replace('/[^\d+]/', '', $b['phone']) : null;

        return response()->json([
            'settings' => $s,
            'reviews' => Review::query()->where('is_published', true)->orderBy('sort_order')->get(['id', 'name', 'source', 'rating', 'body', 'context']),
            'faqs' => Faq::query()->where('is_published', true)->orderBy('sort_order')->get(['id', 'page', 'question', 'answer'])->groupBy('page'),
            'stock_count' => Car::query()->public()->count(),
            'recently_sold' => ($s['home']['sold_show'] ?? true)
                ? CarData::collection(Car::query()->where('status', 'sold')->orderByDesc('sold_at')->orderByDesc('updated_at')
                    ->limit(max(1, min(24, (int) ($s['home']['sold_limit'] ?? 10))))->get())
                : [],
        ])->setPublic()->setMaxAge(0)->setSharedMaxAge(30);
    }
}
