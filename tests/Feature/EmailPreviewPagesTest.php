<?php

declare(strict_types=1);

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;
use TimeZHero\FilamentEmailPreviews\Mailables\MailableDiscovery;
use TimeZHero\FilamentEmailPreviews\Pages\EmailPreviews;
use TimeZHero\FilamentEmailPreviews\Parameters\ModelLookup;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\FailingMail;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\Nested\EveryParameterMail;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\NotAMailable;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\SimpleMail;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

/**
 * @param  class-string<Mailable>  $mailableClass
 */
function previewKey(string $mailableClass): string
{
    return MailableDiscovery::keyFor($mailableClass);
}

it('forbids the page outside the local environment by default', function (array $parameters) {
    Livewire::test(EmailPreviews::class, $parameters)->assertForbidden();
})->with([
    'nothing selected' => [[]],
    'a mailable selected' => [['mailable' => 'timezhero-filament-email-previews-tests-fixtures-mail-simple-mail']],
]);

it('follows the authorization callback when one is set', function () {
    $this->allowPreviews();
    Livewire::test(EmailPreviews::class)->assertOk();

    $this->actAsLocalEnvironment();
    FilamentEmailPreviewsPlugin::get()->authorize(fn (): bool => false);
    Livewire::test(EmailPreviews::class)->assertForbidden();
});

it('allows the local environment by default', function () {
    $this->actAsLocalEnvironment();

    Livewire::test(EmailPreviews::class)->assertOk();
});

it('lists the discovered mailables without rendering any of them', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class)
        ->assertOk()
        ->assertSee(['Simple Mail', 'Every Parameter Mail', 'Failing Mail', 'Select an email'])
        ->assertDontSee(['Abstract Mail', 'Simple subject'])
        ->assertNotDispatched(EmailPreviews::RENDERED_EVENT);
});

it('answers 404 for a key that is not a discovered mailable', function (string $key) {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => $key])->assertNotFound();
    Livewire::test(EmailPreviews::class)->call('selectMailable', $key)->assertNotFound();
})->with([
    'unknown' => ['unknown-mail'],
    'a class name' => [SimpleMail::class],
    'a discovered non-mailable' => ['timezhero-filament-email-previews-tests-fixtures-mail-not-a-mailable'],
]);

it('shows nothing when the selection is tampered with after loading', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class)
        ->set('mailable', NotAMailable::class)
        ->assertOk()
        ->assertSee('Select an email')
        ->set('data.headline', 'Hello')
        ->assertNotDispatched(EmailPreviews::RENDERED_EVENT)
        ->tap(fn ($component) => expect($component->instance()->form->getComponents())->toBe([]));
});

it('renders the mailable given in the url on load', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(SimpleMail::class)])
        ->assertOk()
        ->assertSee(['Simple subject', 'sandbox', 'This email takes no parameters.'])
        ->assertDontSee('Select an email');
});

it('renders a mailable once it is selected', function () {
    $this->allowPreviews();

    $rendered = fn (string $event, array $parameters): bool => $parameters['subject'] === 'Simple subject'
        && str_contains($parameters['html'], 'Simple body');

    Livewire::test(EmailPreviews::class)
        ->call('selectMailable', previewKey(SimpleMail::class))
        ->assertSet('mailable', previewKey(SimpleMail::class))
        ->assertSee('This email takes no parameters.')
        ->assertDispatched(EmailPreviews::RENDERED_EVENT, $rendered);
});

it('swaps the parameters and clears the preview when another mailable needs input', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(SimpleMail::class)])
        ->call('selectMailable', previewKey(EveryParameterMail::class))
        ->assertHasNoFormErrors([], 'form')
        ->assertSchemaStateSet(['user' => null, 'signature' => '{{ signature }}', 'reference' => '{{ reference }}'], 'form')
        ->assertDontSee('This email takes no parameters.')
        ->assertDispatched(
            EmailPreviews::RENDERED_EVENT,
            fn (string $event, array $parameters): bool => $parameters['subject'] === null && $parameters['html'] === null,
        );
});

it('prefills every parameter with a sample value, whatever its default, and keeps the html out of the component state', function () {
    $this->allowPreviews();
    UserFactory::new()->create();
    $latest = UserFactory::new()->create();

    $component = Livewire::test(EmailPreviews::class, ['mailable' => previewKey(EveryParameterMail::class)])
        ->assertOk()
        ->assertHasNoFormErrors([], 'form')
        ->assertSchemaStateSet([
            'user' => $latest->getKey(),
            'headline' => '{{ headline }}',
            'count' => 1,
            'ratio' => 1.5,
            'tone' => 1,
            'weekday' => 'Monday',
            'lines' => "[\n    \"lorem_ipsum\"\n]",
            'topics' => "[\n    \"lorem_ipsum\"\n]",
            'reviewer' => $latest->getKey(),
            'note' => '{{ note }}',
            'signature' => '{{ signature }}',
            'reference' => '{{ reference }}',
        ], 'form')
        ->assertSee('sandbox');

    expect(array_keys($component->instance()->all()))->not->toContain('initialPreview');
});

it('builds the mailable from every kind of input', function () {
    $this->allowPreviews();
    $user = UserFactory::new()->create(['name' => 'Anna']);
    config()->set('app.name', 'Preview App');

    Livewire::test(EmailPreviews::class)
        ->call('selectMailable', previewKey(EveryParameterMail::class))
        ->fillForm([
            'user' => $user->getKey(),
            'count' => 3,
            'ratio' => 1.5,
            'flag' => true,
            'tone' => 2,
            'weekday' => 'Friday',
            'sentAt' => '2026-12-06 09:30:00',
            'dueAt' => '2026-12-24 18:00:00',
            'lines' => '["first", "second"]',
            'topics' => '["news"]',
            'reviewer' => null,
            'note' => '',
            'signature' => '',
            'reference' => '',
        ], 'form')
        ->set('data.headline', 'Hello')
        ->assertHasNoFormErrors([], 'form')
        ->assertDispatched(
            EmailPreviews::RENDERED_EVENT,
            fn (string $event, array $parameters): bool => $parameters['subject'] === 'Every Parameter Mail'
                && $parameters['html'] === 'Anna|Hello|3|1.5|flagged|Friendly|Friday|2026-12-06|2026-12-24|first,second|news|Preview App|no reviewer|no note|The team|7',
        );
});

it('validates the parameters before building the mailable', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(EveryParameterMail::class)])
        ->fillForm(['count' => 'many', 'lines' => '{not json'], 'form')
        ->set('data.headline', '')
        ->assertHasFormErrors(['user', 'headline', 'count', 'lines'], 'form')
        ->assertNotDispatched(EmailPreviews::RENDERED_EVENT);
});

it('reports a mailable that fails to render', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class)
        ->call('selectMailable', previewKey(FailingMail::class))
        ->assertOk()
        ->assertDispatched(
            EmailPreviews::RENDERED_EVENT,
            fn (string $event, array $parameters): bool => $parameters['html'] === null
                && $parameters['subject'] === null
                && $parameters['failed'] === true
                && ! str_contains(json_encode($parameters), 'The view is broken'),
        );
});

it('shows the warning on load when the mailable in the url fails to render', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(FailingMail::class)])
        ->assertOk()
        ->assertSee(['The email could not be rendered', 'Please check the parameters.'])
        ->assertDontSee('The view is broken');
});

it('clears the warning once the mailable renders again', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(FailingMail::class)])
        ->call('selectMailable', previewKey(SimpleMail::class))
        ->assertDispatched(
            EmailPreviews::RENDERED_EVENT,
            fn (string $event, array $parameters): bool => $parameters['failed'] === false && is_string($parameters['html']),
        );
});

it('refuses to register a class that is not a mailable', function () {
    FilamentEmailPreviewsPlugin::make()->mailables([NotAMailable::class]);
})->throws(InvalidArgumentException::class);

it('merges registered mailables with discovered ones without duplicates', function () {
    $plugin = FilamentEmailPreviewsPlugin::make()
        ->mailables([SimpleMail::class])
        ->discoverMailables(in: __DIR__.'/../Fixtures/Mail', for: 'TimeZHero\\FilamentEmailPreviews\\Tests\\Fixtures\\Mail');

    expect($plugin->getMailables())->toHaveCount(3)
        ->and($plugin->findMailable(previewKey(SimpleMail::class)))->toBe(SimpleMail::class);
});

it('renders again as soon as a parameter changes', function () {
    $this->allowPreviews();
    UserFactory::new()->create(['name' => 'Anna']);

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(EveryParameterMail::class)])
        ->set('data.headline', 'Changed')
        ->assertDispatched(
            EmailPreviews::RENDERED_EVENT,
            fn (string $event, array $parameters): bool => str_contains($parameters['html'], 'Anna|Changed|1|1.5|plain|'),
        );
});

it('paginates the list of mailables', function () {
    $this->allowPreviews();
    $plugin = FilamentEmailPreviewsPlugin::get();
    $mailables = new ReflectionProperty($plugin, 'mailables');
    $mailables->setValue($plugin, collect(range(1, 12))
        ->mapWithKeys(fn (int $number): array => [sprintf('mail-%02d', $number) => SimpleMail::class])
        ->all());

    expect(Livewire::test(EmailPreviews::class)->instance()->getTableRecords())
        ->toHaveCount(EmailPreviews::MAILABLES_PER_PAGE)
        ->total()->toBe(12);
});

it('hints the documented shape of arrays and nothing for other parameters', function () {
    $this->allowPreviews();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(EveryParameterMail::class)])
        ->assertSee(['array&lt;int, string&gt;', 'Collection&lt;int, string&gt;'], escape: false)
        ->assertDontSee('CarbonImmutable');
});

it('accepts a searched record that is not among the preloaded options', function () {
    $this->allowPreviews();
    $oldest = UserFactory::new()->create(['name' => 'Oldest']);
    UserFactory::new()->count(ModelLookup::PRELOADED_LIMIT)->create();

    Livewire::test(EmailPreviews::class, ['mailable' => previewKey(EveryParameterMail::class)])
        ->set('data.user', $oldest->getKey())
        ->assertHasNoFormErrors([], 'form')
        ->assertDispatched(
            EmailPreviews::RENDERED_EVENT,
            fn (string $event, array $parameters): bool => str_starts_with((string) $parameters['html'], 'Oldest|'),
        );
});

it('puts the json editors after every other parameter', function () {
    $this->allowPreviews();

    $names = array_keys(Livewire::test(EmailPreviews::class, ['mailable' => previewKey(EveryParameterMail::class)])
        ->instance()->form->getFlatFields());

    expect(array_slice($names, -2))->toBe(['lines', 'topics']);
});

it('serves the page through the panel', function () {
    $this->actAsLocalEnvironment();

    $this->actingAs(UserFactory::new()->create())
        ->get('/admin/email-previews')
        ->assertOk()
        ->assertSee('Email previews');
});

it('opens the previews to every panel user, or to none, with a boolean', function () {
    FilamentEmailPreviewsPlugin::get()->authorize();
    Livewire::test(EmailPreviews::class)->assertOk();

    $this->actAsLocalEnvironment();
    FilamentEmailPreviewsPlugin::get()->authorize(false);
    Livewire::test(EmailPreviews::class)->assertForbidden();
});

it('ties the previews to an ability of the panel user', function () {
    Gate::define('viewEmailPreviews', fn (User $user): bool => $user->name === 'Allowed');
    FilamentEmailPreviewsPlugin::get()->authorize('viewEmailPreviews');

    Livewire::test(EmailPreviews::class)->assertForbidden();

    $this->actingAs(UserFactory::new()->create(['name' => 'Denied']));
    Livewire::test(EmailPreviews::class)->assertForbidden();

    $this->actingAs(UserFactory::new()->create(['name' => 'Allowed']));
    Livewire::test(EmailPreviews::class)->assertOk();
});

it('scans app/Mail when no directory is configured', function () {
    expect(FilamentEmailPreviewsPlugin::make()->getMailables())->toBe([]);
});

it('labels a model with the configured column', function () {
    $user = UserFactory::new()->create(['email' => 'zed@example.com']);

    $lookup = FilamentEmailPreviewsPlugin::make()
        ->modelLabelColumn(User::class, 'email')
        ->modelLookup(User::class);

    expect($lookup->label($user->getKey()))->toBe("zed@example.com (#{$user->getKey()})");
});
