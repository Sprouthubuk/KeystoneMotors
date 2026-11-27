<?php

namespace App\Mail;

use App\Filament\Resources\Enquiries\EnquiryResource;
use App\Models\Enquiry;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewEnquiry extends Mailable
{
    public function __construct(public Enquiry $enquiry) {}

    public function envelope(): Envelope
    {
        $label = Enquiry::TYPES[$this->enquiry->type] ?? 'Enquiry';
        $about = $this->enquiry->car?->full_title ?? ($this->enquiry->details['registration'] ?? null);

        return new Envelope(
            subject: trim("New {$label} from {$this->enquiry->name}".($about ? " — {$about}" : '')),
            replyTo: $this->enquiry->email ? [new Address($this->enquiry->email, $this->enquiry->name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-enquiry', with: [
            'e' => $this->enquiry,
            'url' => EnquiryResource::getUrl('edit', ['record' => $this->enquiry]),
        ]);
    }
}
