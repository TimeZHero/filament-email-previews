<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Mailables;

final readonly class EmailPreview
{
    public function __construct(
        public string $subject,
        public string $html,
    ) {}
}
