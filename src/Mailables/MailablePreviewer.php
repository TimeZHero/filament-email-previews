<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Mailables;

use Illuminate\Contracts\Container\Container;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Throwable;
use TimeZHero\FilamentEmailPreviews\Parameters\MailableParameter;
use TimeZHero\FilamentEmailPreviews\Parameters\ParameterCaster;

final readonly class MailablePreviewer
{
    public function __construct(
        private Container $container,
        private LoggerInterface $logger,
    ) {}

    /**
     * @param  class-string<Mailable>  $mailableClass
     * @param  array<string, mixed>  $state
     *
     * @throws Throwable
     */
    public function render(string $mailableClass, array $state): EmailPreview
    {
        try {
            /** @var Mailable $mailable */
            $mailable = $this->container->make($mailableClass, $this->arguments($mailableClass, $state));

            $html = $mailable->render();
        } catch (Throwable $exception) {
            $this->logger->warning('Email preview failed', [
                'mailable' => $mailableClass,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }

        $this->logger->info('Email preview rendered', ['mailable' => $mailableClass]);

        return new EmailPreview(
            subject: filled($mailable->subject)
                ? $mailable->subject
                : Str::headline(class_basename($mailableClass)),
            html: $html,
        );
    }

    /**
     * @param  class-string<Mailable>  $mailableClass
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function arguments(string $mailableClass, array $state): array
    {
        $arguments = [];

        foreach (MailableParameter::allFor($mailableClass) as $parameter) {
            if ($parameter->hasField()) {
                $arguments[$parameter->name()] = ParameterCaster::cast($parameter, $state[$parameter->name()] ?? null);
            }
        }

        return $arguments;
    }
}
