<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Starter content for launch. Everything here is editable in the admin. */
    public function run(): void
    {
        if (Faq::query()->exists()) {
            return;
        }

        $faqs = [
            ['Does every car come with the warranty?', 'Yes. 3 months\' warranty is included with every car we sell, at no extra cost.'],
            ['Can I extend my warranty?', 'Ask us when you buy and we\'ll talk you through the options.'],
            ['Where can repairs be carried out?', 'Get in touch first and we\'ll arrange where the car should be looked at.'],
            ['What do I need to do to make a claim?', 'Call us as soon as you notice a problem, before any work is done elsewhere.'],
        ];
        foreach ($faqs as $i => [$q, $a]) {
            Faq::create(['page' => 'warranty', 'question' => $q, 'answer' => $a, 'sort_order' => $i]);
        }
    }
}
