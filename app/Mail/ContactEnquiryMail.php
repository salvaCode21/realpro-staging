<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContactEnquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    // $enquiry: id, name, phone (10 digits, no country code), location, message
    public function __construct(public array $enquiry)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "New enquiry from {$this->enquiry['name']} ({$this->enquiry['location']})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contact-enquiry',
            text: 'emails.contact-enquiry-text',
            with: ['e' => $this->enquiry],
        );
    }
}
