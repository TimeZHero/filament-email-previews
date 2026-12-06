<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests\Fixtures;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Enumerable;

/**
 * Kept out of the discovered directory: it only exercises the loosely typed parameters.
 */
class LooseMail extends Mailable
{
    /** @var list<string> */
    public array $extras;

    /**
     * @param  Enumerable<int, string>  $items
     */
    public function __construct(public $untyped, public Enumerable $items, string ...$extras)
    {
        $this->extras = array_values($extras);
    }

    public function content(): Content
    {
        return new Content(htmlString: implode('|', [$this->untyped, $this->items->implode(','), count($this->extras)]));
    }
}
