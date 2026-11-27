<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\Enquiry;
use App\Models\Setting;
use App\Models\User;
use App\Mail\NewEnquiry;
use App\Filament\Pages\SiteSettings;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAndApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
    }

    public function test_admin_pages_render(): void
    {
        $this->get('/admin')->assertRedirect();
        $user = User::factory()->create();
        $car = Car::first();
        Enquiry::create(['type' => 'valuation', 'name' => 'A', 'phone' => '1', 'details' => ['registration' => 'AB12CDE', 'Mileage' => '1000']]);
        $e = Enquiry::first();

        foreach ([
            '/admin', '/admin/cars', '/admin/cars/create', "/admin/cars/{$car->id}/edit",
            '/admin/enquiries', "/admin/enquiries/{$e->id}/edit", '/admin/reviews', '/admin/reviews/create',
            '/admin/faqs', '/admin/users', '/admin/site-settings', '/admin/profile',
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_site_settings_save_reaches_api(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(SiteSettings::class)
            ->set('data.business.phone', '01425 123456')
            ->set('data.warranty.months', 6)
            ->call('save')
            ->assertHasNoErrors();

        $this->getJson('/api/v1/site')
            ->assertJsonPath('settings.business.phone', '01425 123456')
            ->assertJsonPath('settings.business.phone_href', 'tel:01425123456')
            ->assertJsonPath('settings.warranty.months', 6);
    }

    public function test_sold_and_draft_cars_are_hidden(): void
    {
        $car = Car::first();
        $this->getJson("/api/v1/cars/{$car->slug}")->assertOk()->assertJsonCount(3, 'similar');
        $car->update(['status' => 'sold']);
        $this->assertNotNull($car->fresh()->sold_at);
        $this->getJson("/api/v1/cars/{$car->slug}")->assertNotFound();
        $this->getJson('/api/v1/cars')->assertJsonPath('meta.total', 8);
    }

    public function test_filters(): void
    {
        $this->getJson('/api/v1/cars?transmission=Manual')->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/cars?fuel_type=Hybrid')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/cars?max_price=15000&sort=price_desc')->assertJsonPath('data.0.price', 14295);
    }

    public function test_enquiry_emails_the_business(): void
    {
        Mail::fake();
        Setting::saveGroups(['business' => array_merge(Setting::defaults()['business'], ['email' => 'nick@example.com'])]);
        $this->postJson('/api/v1/enquiries', ['type' => 'contact', 'name' => 'Sam', 'email' => 'sam@example.com', 'message' => 'Hi'])->assertCreated();
        Mail::assertSent(NewEnquiry::class, fn ($m) => $m->hasTo('nick@example.com'));
    }

    public function test_forms_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/enquiries', ['type' => 'contact', 'name' => 'Sam', 'phone' => '1'])->assertCreated();
        }
        $this->postJson('/api/v1/enquiries', ['type' => 'contact', 'name' => 'Sam', 'phone' => '1'])->assertStatus(429);
    }

    public function test_create_car_through_admin_form(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(\App\Filament\Resources\Cars\Pages\CreateCar::class)
            ->fillForm([
                'make' => 'Skoda', 'model' => 'Octavia', 'variant' => '2.0 TDI SE L Estate', 'year' => 2021,
                'mileage' => 30500, 'fuel_type' => 'Diesel', 'transmission' => 'Manual', 'price' => 14995,
                'status' => 'available', 'features' => ['Sat nav'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->getJson('/api/v1/cars/2021-skoda-octavia-20-tdi-se-l-estate')
            ->assertOk()->assertJsonPath('data.price', 14995)->assertJsonPath('data.features.0', 'Sat nav');
    }
}
