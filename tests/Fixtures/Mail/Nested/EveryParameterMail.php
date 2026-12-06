<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\Nested;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Collection;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Enums\Tone;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Enums\Weekday;
use Workbench\App\Models\User;

class EveryParameterMail extends Mailable
{
    /**
     * @param  array<int, string>  $lines
     * @param  Collection<int, string>  $topics
     */
    public function __construct(
        public User $user,
        public string $headline,
        public int $count,
        public float $ratio,
        public bool $flag,
        public Tone $tone,
        public Weekday $weekday,
        public CarbonImmutable $sentAt,
        public DateTimeInterface $dueAt,
        public array $lines,
        public Collection $topics,
        public Repository $configuration,
        public ?User $reviewer = null,
        public ?string $note = null,
        public string $signature = 'The team',
        public int|string $reference = 7,
    ) {}

    public function content(): Content
    {
        return new Content(htmlString: implode('|', [
            $this->user->name,
            $this->headline,
            $this->count,
            $this->ratio,
            $this->flag ? 'flagged' : 'plain',
            $this->tone->name,
            $this->weekday->name,
            $this->sentAt->toDateString(),
            $this->dueAt->format('Y-m-d'),
            implode(',', $this->lines),
            $this->topics->implode(','),
            $this->configuration->get('app.name'),
            $this->reviewer === null ? 'no reviewer' : $this->reviewer->name,
            $this->note ?? 'no note',
            $this->signature,
            $this->reference,
        ]));
    }
}
