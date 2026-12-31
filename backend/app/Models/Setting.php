<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Site-wide editable content, stored as one JSON row per group
 * (business, home, about, sell, warranty, seo).
 */
class Setting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function defaults(): array
    {
        return [
            'business' => [
                'name' => 'Keystone Motor Sales Ltd',
                'phone' => '',
                'email' => '',
                'accounts_email' => '',
                'address_line_1' => '',
                'address_line_2' => '',
                'town' => 'Ringwood',
                'county' => 'Hampshire',
                'postcode' => '',
                'maps_link' => '',
                'maps_embed_url' => '',
                'facebook_url' => '',
                'instagram_url' => '',
                'company_number' => '',
                'opening_hours' => [
                    ['days' => 'Monday – Friday', 'hours' => ''],
                    ['days' => 'Saturday', 'hours' => ''],
                    ['days' => 'Sunday', 'hours' => 'Closed'],
                ],
                'hours_summary' => '',
                'viewing_note' => 'Viewings by appointment welcome.',
            ],
            'home' => [
                'hero_eyebrow' => 'Quality used cars · Ringwood, Hampshire',
                'hero_heading' => 'Your next car,',
                'hero_heading_highlight' => 'chosen by a technician.',
                'hero_text' => 'Hand-picked used cars, from sensible everyday runarounds to something a little more premium. Every car comes with 3 months\' warranty, and part exchange is always welcome.',
                'hero_image' => null,
                'why_heading' => 'Run by a technician, not a salesman',
                'why_text' => 'Keystone Motor Sales is owned by a vehicle technician with over 14 years in the trade, who has dealt with cars in every aspect, from diagnostics and repairs to buying and selling. That experience goes into every car we choose to put on the forecourt.',
                'why_image' => null,
                'stats' => [
                    ['value' => '14+', 'label' => 'Years as a technician'],
                    ['value' => '3', 'label' => 'Months\' warranty included'],
                    ['value' => 'P/X', 'label' => 'Part exchange welcome'],
                ],
                'sold_show' => true,
                'sold_limit' => 10,
            ],
            'about' => [
                'heading' => 'Quality used cars,',
                'heading_highlight' => 'from people who know cars.',
                'subheading' => 'Run by a technician with 14+ years in the trade',
                'body' => "<p>Keystone Motor Sales is a Ringwood-based dealer selling quality used cars, from affordable everyday cars to something a little more premium.</p><p>The business is owned by a vehicle technician with over 14 years' experience, who has dealt with cars in every aspect, from servicing and diagnostics to repairs, buying and selling. That means every car on our forecourt has been chosen by someone who knows what to look for, and you'll get straight answers to your questions.</p><p>Part exchange is always available, and if you just want to sell your car, we'll buy it from you for a good price.</p>",
                'image' => null,
                'location_heading' => 'Based in Ringwood, Hampshire',
                'location_text' => 'Close to the A31 and within easy reach of Bournemouth, Poole, Christchurch and the New Forest. Pop in to see the cars, or call ahead to book a viewing.',
            ],
            'sell' => [
                'heading' => 'Get a good price',
                'heading_highlight' => 'for your car.',
                'text' => 'Want to sell your car outright, or put it towards your next one? Tell us a few details and we\'ll come back to you with a fair, honest price. Valued by someone who has worked on cars for over 14 years.',
                'points' => ['No obligation, no pressure', 'We buy cars even if you\'re not buying from us', 'Part exchange against any car in the showroom'],
            ],
            'warranty' => [
                'months' => 3,
                'intro' => 'Every car we sell comes with 3 months\' warranty included in the price. If something goes wrong after you drive away, you\'re covered, and you\'ll be dealing with people who know cars inside out.',
                'covered' => ['Engine', 'Gearbox', 'Electrics', 'Cooling system', 'Fuel system'],
                'not_covered' => ['The clutch', 'Normal wear and tear items like tyres, brake pads and wiper blades', 'Routine servicing and consumables', 'Damage from accidents or misuse'],
                'small_print' => '',
                'steps' => [
                    ['title' => 'Get in touch', 'text' => 'Call us as soon as you notice a problem, before getting any work done elsewhere.'],
                    ['title' => 'We take a look', 'text' => 'We\'ll arrange for the car to be checked and confirm what\'s needed.'],
                    ['title' => 'Back on the road', 'text' => 'Covered repairs are sorted under your warranty so you\'re back driving.'],
                ],
            ],
            'seo' => [
                'title' => 'Keystone Motor Sales | Quality Used Cars in Ringwood, Hampshire',
                'description' => 'Quality used cars in Ringwood, Hampshire. 3 months\' warranty on every car, part exchange welcome, and we buy cars. Owned by a technician with 14+ years\' experience.',
                'og_image' => null,
            ],
            'notifications' => [
                'email' => '',
                'copy_to' => '',
                'auto_reply' => true,
                'auto_reply_note' => '',
            ],
        ];
    }

    /** Defaults merged with whatever the client has saved. */
    /**
     * The cache key includes a fingerprint of the defaults, so adding a new setting
     * in an update refreshes the cache straight away instead of serving the old shape.
     */
    protected static function cacheKey(): string
    {
        return 'site-settings:'.substr(md5(serialize(static::defaults())), 0, 10);
    }

    public static function allValues(): array
    {
        return Cache::rememberForever(static::cacheKey(), function () {
            $stored = static::query()->pluck('value', 'key')->all();
            $out = [];
            foreach (static::defaults() as $group => $defaults) {
                $saved = $stored[$group] ?? [];
                $out[$group] = array_replace($defaults, array_filter($saved ?? [], fn ($v) => $v !== null));
            }

            return $out;
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return Arr::get(static::allValues(), $key, $default);
    }

    public static function saveGroups(array $groups): void
    {
        foreach ($groups as $group => $value) {
            static::query()->updateOrCreate(['key' => $group], ['value' => $value]);
        }
        Cache::forget(static::cacheKey());
    }
}
