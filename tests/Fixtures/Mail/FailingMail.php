<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use RuntimeException;

class FailingMail extends Mailable
{
    public function content(): Content
    {
        throw new RuntimeException('The view is broken');
    }
}
