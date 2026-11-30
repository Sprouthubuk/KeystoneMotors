<?php

namespace Tests\Feature;

use App\Mail\EnquiryReceived;
use App\Mail\NewEnquiry;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EnquiryEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutDefer();
        Mail::fake();
        Setting::saveGroups([
            'business' => array_merge(Setting::allValues()['business'], ['email' => 'enquiries@keystonemotorsales.co.uk']),
            'notifications' => ['email' => '', 'copy_to' => 'nick@keystonemotorsales.co.uk', 'auto_reply' => true, 'auto_reply_note' => ''],
        ]);
    }

    public function test_contact_form_emails_the_inbox_and_the_customer(): void
    {
        $this->postJson('/api/v1/enquiries', [
            'type' => 'contact', 'name' => 'Sarah Jenkins', 'email' => 'sarah@example.com', 'message' => 'Hello',
        ])->assertCreated();

        Mail::assertSent(NewEnquiry::class, fn ($m) => $m->hasTo('enquiries@keystonemotorsales.co.uk')
            && $m->hasCc('nick@keystonemotorsales.co.uk')
            && $m->hasReplyTo('sarah@example.com'));
        Mail::assertSent(EnquiryReceived::class, fn ($m) => $m->hasTo('sarah@example.com')
            && $m->hasReplyTo('enquiries@keystonemotorsales.co.uk'));
    }

    public function test_no_confirmation_without_an_email_or_when_turned_off(): void
    {
        $this->postJson('/api/v1/enquiries', ['type' => 'contact', 'name' => 'Tom', 'phone' => '07700900123'])->assertCreated();
        Mail::assertSent(NewEnquiry::class);
        Mail::assertNotSent(EnquiryReceived::class);

        Setting::saveGroups(['notifications' => array_merge(Setting::allValues()['notifications'], ['auto_reply' => false])]);
        $this->postJson('/api/v1/valuations', [
            'mode' => 'sell', 'registration' => 'wr19 xyz', 'mileage' => '42000', 'name' => 'Tom', 'email' => 'tom@example.com',
        ])->assertCreated();
        Mail::assertNotSent(EnquiryReceived::class);
    }

    public function test_emails_render_with_the_brand_theme(): void
    {
        $this->postJson('/api/v1/valuations', [
            'mode' => 'part_exchange', 'registration' => 'wr19 xyz', 'mileage' => '42000', 'name' => 'Tom Baker', 'email' => 'tom@example.com',
        ]);

        Mail::assertSent(EnquiryReceived::class, function ($m) {
            $html = $m->render();

            return str_contains($html, 'keystone-logo.png') && str_contains($html, 'WR19 XYZ') && str_contains($html, '#e0b23a');
        });
    }
}
