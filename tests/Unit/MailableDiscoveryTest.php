<?php

declare(strict_types=1);

use TimeZHero\FilamentEmailPreviews\Mailables\MailableDiscovery;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\FailingMail;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\Nested\EveryParameterMail;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\SimpleMail;

it('finds the instantiable mailables of a directory, nested ones included', function () {
    $mailables = MailableDiscovery::in(
        __DIR__.'/../Fixtures/Mail',
        'TimeZHero\\FilamentEmailPreviews\\Tests\\Fixtures\\Mail',
    );

    expect($mailables)->toEqualCanonicalizing([FailingMail::class, EveryParameterMail::class, SimpleMail::class]);
});

it('finds nothing in a missing directory', function () {
    expect(MailableDiscovery::in(__DIR__.'/missing', 'App\\Mail'))->toBe([]);
});

it('builds a url-safe key from the class name', function () {
    expect(MailableDiscovery::keyFor('App\\Mail\\Orders\\OrderShippedMail'))->toBe('app-mail-orders-order-shipped-mail');
});

it('does not preview a class that does not exist', function () {
    expect(MailableDiscovery::isPreviewable('Missing\\Mailable'))->toBeFalse();
});
