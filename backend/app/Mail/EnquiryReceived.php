<?php

namespace App\Mail;

use App\Models\Enquiry;
use App\Models\Setting;
use App\Support\ImageVariants;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Confirmation sent to the customer after they submit a form. */
class EnquiryReceived extends Mailable
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $e = $this->enquiry;
        $subject = match ($e->type) {
            'vehicle' => $e->car ? "Your enquiry about the {$e->car->full_title}" : 'Thanks for your enquiry',
            'valuation' => 'We\'ve got your car\'s details',
            default => 'Thanks for getting in touch',
        };
        $inbox = Setting::get('business.email') ?: config('mail.from.address');

        return new Envelope(
            subject: $subject,
            replyTo: [new Address($inbox, Setting::get('business.name') ?: config('mail.from.name'))],
        );
    }

    public function content(): Content
    {
        $e = $this->enquiry;
        $site = rtrim(config('app.frontend_url') ?: config('app.url'), '/');
        $biz = Setting::allValues()['business'];

        return new Content(markdown: 'mail.enquiry-received', with: [
            'e' => $e,
            'firstName' => trim(strtok($e->name, ' ')) ?: $e->name,
            'biz' => $biz,
            'site' => $site,
            'carUrl' => $e->car ? "{$site}/showroom/{$e->car->slug}" : null,
            'carImage' => $e->car ? (ImageVariants::urls($e->car->images[0] ?? null)['sm'] ?? null) : null,
            'note' => Setting::get('notifications.auto_reply_note'),
            'warrantyMonths' => Setting::get('warranty.months', 3),
        ]);
    }
}
