<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use TimeZHero\FilamentEmailPreviews\Parameters\MailableParameter;
use TimeZHero\FilamentEmailPreviews\Parameters\ParameterCaster;
use TimeZHero\FilamentEmailPreviews\Parameters\ParameterField;
use TimeZHero\FilamentEmailPreviews\Parameters\ParameterKind;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Enums\Tone;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Enums\Weekday;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\LooseMail;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\Nested\EveryParameterMail;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Mail\SimpleMail;
use Workbench\Database\Factories\UserFactory;

/**
 * @return array<string, MailableParameter>
 */
function everyParameter(): array
{
    $parameters = [];

    foreach (MailableParameter::allFor(EveryParameterMail::class) as $parameter) {
        $parameters[$parameter->name()] = $parameter;
    }

    return $parameters;
}

it('has no parameters for a mailable without a constructor', function () {
    expect(MailableParameter::allFor(SimpleMail::class))->toBe([]);
});

it('maps each parameter type to a field', function (string $name, string $fieldClass) {
    expect(ParameterField::for(everyParameter()[$name]))->toBeInstanceOf($fieldClass);
})->with([
    ['user', Select::class],
    ['headline', TextInput::class],
    ['count', TextInput::class],
    ['ratio', TextInput::class],
    ['flag', Toggle::class],
    ['tone', Select::class],
    ['weekday', Select::class],
    ['sentAt', DateTimePicker::class],
    ['dueAt', DateTimePicker::class],
    ['lines', CodeEditor::class],
    ['topics', CodeEditor::class],
    ['reviewer', Select::class],
    ['note', TextInput::class],
    ['signature', TextInput::class],
    ['reference', TextInput::class],
]);

it('leaves other class parameters to the container', function () {
    expect(everyParameter()['configuration']->hasField())->toBeFalse();
    expect(everyParameter()['user']->hasField())->toBeTrue();
});

it('requires only parameters without a default that do not allow null', function (string $name, bool $required) {
    expect(ParameterField::for(everyParameter()[$name])->isRequired())->toBe($required);
})->with([
    ['headline', true],
    ['user', true],
    ['flag', false],
    ['reviewer', false],
    ['note', false],
    ['signature', false],
]);

it('lists enum cases as options', function () {
    expect(ParameterField::for(everyParameter()['tone'])->getOptions())->toBe([1 => 'Formal', 2 => 'Friendly']);
    expect(ParameterField::for(everyParameter()['weekday'])->getOptions())->toBe(['Monday' => 'Monday', 'Friday' => 'Friday']);
});

it('casts form state to the declared type', function () {
    $user = UserFactory::new()->create();
    $parameters = everyParameter();

    expect(ParameterCaster::cast($parameters['user'], (string) $user->getKey())->is($user))->toBeTrue();
    expect(ParameterCaster::cast($parameters['headline'], 'Hello'))->toBe('Hello');
    expect(ParameterCaster::cast($parameters['count'], '12'))->toBe(12);
    expect(ParameterCaster::cast($parameters['ratio'], '1.5'))->toBe(1.5);
    expect(ParameterCaster::cast($parameters['flag'], true))->toBeTrue();
    expect(ParameterCaster::cast($parameters['flag'], false))->toBeFalse();
    expect(ParameterCaster::cast($parameters['tone'], '2'))->toBe(Tone::Friendly);
    expect(ParameterCaster::cast($parameters['weekday'], 'Friday'))->toBe(Weekday::Friday);
    expect(ParameterCaster::cast($parameters['sentAt'], '2026-12-06 09:30:00'))->toBeInstanceOf(CarbonImmutable::class);
    expect(ParameterCaster::cast($parameters['dueAt'], '2026-12-06 09:30:00'))->toBeInstanceOf(Carbon::class);
    expect(ParameterCaster::cast($parameters['lines'], '["first", "second"]'))->toBe(['first', 'second']);
    expect(ParameterCaster::cast($parameters['topics'], '["news"]'))->toBeInstanceOf(Collection::class)->all()->toBe(['news']);
    expect(ParameterCaster::cast($parameters['reference'], '15'))->toBe('15');
});

it('casts blank state to the default or to null', function () {
    $parameters = everyParameter();

    expect(ParameterCaster::cast($parameters['signature'], ''))->toBe('The team');
    expect(ParameterCaster::cast($parameters['reference'], null))->toBe(7);
    expect(ParameterCaster::cast($parameters['note'], null))->toBeNull();
    expect(ParameterCaster::cast($parameters['reviewer'], null))->toBeNull();
});

it('rejects malformed json', function () {
    ParameterCaster::cast(everyParameter()['lines'], '{not json');
})->throws(JsonException::class);

it('treats an untyped parameter as text, a variadic one as resolved by the container', function () {
    [$untyped, $items, $extras] = MailableParameter::allFor(LooseMail::class);

    expect($untyped->type)->toBe('string')
        ->and($untyped->kind)->toBe(ParameterKind::Text)
        ->and($items->kind)->toBe(ParameterKind::Json)
        ->and($extras->hasField())->toBeFalse();
});

it('casts json to a collection for a parameter typed with a collection interface', function () {
    [, $items] = MailableParameter::allFor(LooseMail::class);

    expect(ParameterCaster::cast($items, '["first"]'))->toBeInstanceOf(Collection::class)->all()->toBe(['first']);
});

it('casts an unknown enum key to null', function () {
    expect(ParameterCaster::cast(everyParameter()['tone'], '99'))->toBeNull();
});
