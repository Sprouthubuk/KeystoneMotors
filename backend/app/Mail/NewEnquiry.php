<?php

namespace App\Mail;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use App\Support\ImageVariants;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Facades\Storage;

/** Sent to the enquiries inbox whenever a form on the website is submitted. */
class NewEnquiry extends Mailable
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $e = $this->enquiry;
        $about = match ($e->type) {
            'vehicle' => $e->car?->full_title,
            'valuation' => $e->details['registration'] ?? null,
            default => $e->subject,
        };
        $label = match ($e->type) {
            'vehicle' => 'Car enquiry',
            'valuation' => $e->subject === 'Part exchange' ? 'Part exchange' : 'Valuation request',
            default => 'Website enquiry',
        };

        return new Envelope(
            subject: "{$label}: {$e->name}".($about ? " – {$about}" : ''),
            replyTo: $e->email ? [new Address($e->email, $e->name)] : [],
        );
    }

    public function content(): Content
    {
        $e = $this->enquiry;
        $site = rtrim(config('app.frontend_url') ?: config('app.url'), '/');

        return new Content(markdown: 'mail.new-enquiry', with: [
            'e' => $e,
            'adminUrl' => EnquiryResource::getUrl('edit', ['record' => $e]),
            'carUrl' => $e->car ? "{$site}/showroom/{$e->car->slug}" : null,
            'carImage' => $e->car ? (ImageVariants::urls($e->car->images[0] ?? null)['sm'] ?? null) : null,
            'photos' => collect($e->photos ?? [])->map(fn ($p) => Storage::disk('public')->url($p))->all(),
            'telHref' => $e->phone ? 'tel:'.preg_replace('/[^\d+]/', '', $e->phone) : null,
        ]);
    }
}
