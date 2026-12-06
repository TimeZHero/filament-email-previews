<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SimpleMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Simple subject');
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>Simple body</p>');
    }
}
