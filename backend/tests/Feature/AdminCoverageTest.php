<?php

namespace Tests\Feature;

use App\Filament\Resources\Cars\Pages\EditCar;
use App\Filament\Resources\Cars\Pages\ListCars;
use App\Filament\Resources\Enquiries\Pages\EditEnquiry;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\Faq;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCoverageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seed(DemoSeeder::class);
    }

    public function test_every_admin_screen_loads(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/password-reset/request')->assertOk();

        $user = User::factory()->create();
        $car = Car::first();
        $enquiries = [
            Enquiry::create(['type' => 'vehicle', 'car_id' => $car->id, 'name' => 'A', 'email' => 'a@example.com', 'message' => 'Hi', 'details' => ['Part exchange reg' => 'AB12CDE']]),
            Enquiry::create(['type' => 'contact', 'name' => 'B', 'phone' => '0123', 'subject' => 'Warranty']),
            Enquiry::create(['type' => 'valuation', 'name' => 'C', 'phone' => '1', 'subject' => 'Sell my car', 'details' => ['registration' => 'AB12CDE', 'Mileage' => '1000'], 'photos' => ['valuations/x.jpg']]),
        ];
        $urls = [
            '/admin', '/admin/cars', '/admin/cars/create', "/admin/cars/{$car->id}/edit",
            '/admin/enquiries', '/admin/reviews', '/admin/reviews/create', '/admin/reviews/'.Review::first()->id.'/edit',
            '/admin/faqs', '/admin/faqs/create', '/admin/faqs/'.Faq::first()->id.'/edit',
            '/admin/users', '/admin/users/create', "/admin/users/{$user->id}/edit",
            '/admin/site-settings', '/admin/profile',
        ];
        foreach ($enquiries as $e) {
            $urls[] = "/admin/enquiries/{$e->id}/edit";
        }
        foreach ($urls as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_editing_and_selling_a_car(): void
    {
        $this->actingAs(User::factory()->create());
        $car = Car::first();

        Livewire::test(EditCar::class, ['record' => $car->getRouteKey()])
            ->fillForm(['price' => 9995, 'status' => 'sold'])
            ->call('save')
            ->assertHasNoFormErrors();

        $car->refresh();
        $this->assertSame(9995, (int) $car->price);
        $this->assertNotNull($car->sold_at);
        $this->getJson("/api/v1/cars/{$car->slug}")->assertNotFound();
        Livewire::test(ListCars::class)->assertOk();
    }

    public function test_updating_an_enquiry_status(): void
    {
        $this->actingAs(User::factory()->create());
        $e = Enquiry::create(['type' => 'contact', 'name' => 'B', 'phone' => '0123']);

        Livewire::test(EditEnquiry::class, ['record' => $e->getRouteKey()])
            ->fillForm(['status' => 'contacted'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('contacted', $e->refresh()->status);
    }

    public function test_bad_filter_values_are_rejected_cleanly(): void
    {
        foreach (['max_price=abc', 'sort=bogus', 'make[]=x', 'page=-1'] as $q) {
            $this->assertContains($this->getJson('/api/v1/cars?'.$q)->status(), [200, 422], $q);
        }
        $this->getJson('/api/v1/cars/does-not-exist')->assertNotFound();
    }

    public function test_recently_sold_cars_are_listed_on_the_site_api(): void
    {
        $sold = Car::query()->take(3)->get();
        $sold->each(fn (Car $c) => $c->update(['status' => 'sold']));

        $res = $this->getJson('/api/v1/site')->assertOk();
        $this->assertCount(3, $res->json('recently_sold'));
        $this->assertSame('Sold', $res->json('recently_sold.0.badge'));
        $this->assertNotNull($res->json('recently_sold.0.sold_at'));
        // Sold cars stay out of the showroom.
        $this->assertNotContains($sold->first()->slug, collect($this->getJson('/api/v1/cars')->json('data'))->pluck('slug'));

        \App\Models\Setting::saveGroups(['home' => array_merge(\App\Models\Setting::allValues()['home'], ['sold_show' => false])]);
        $this->assertCount(0, $this->getJson('/api/v1/site')->json('recently_sold'));
    }
}
