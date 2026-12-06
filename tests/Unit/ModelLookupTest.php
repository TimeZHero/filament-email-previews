<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use TimeZHero\FilamentEmailPreviews\Parameters\ModelLookup;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Models\LabelLessRecord;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\Models\StringKeyRecord;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

it('searches by label prefix or exact key and labels the results', function () {
    $anna = UserFactory::new()->create(['name' => 'Anna']);
    $annabel = UserFactory::new()->create(['name' => 'Annabel']);
    $joanna = UserFactory::new()->create(['name' => 'Joanna']);

    $lookup = new ModelLookup(User::class);

    expect($lookup->search('Ann'))->toBe([
        $anna->getKey() => "Anna (#{$anna->getKey()})",
        $annabel->getKey() => "Annabel (#{$annabel->getKey()})",
    ]);
    expect($lookup->search((string) $joanna->getKey()))->toBe([$joanna->getKey() => "Joanna (#{$joanna->getKey()})"]);
    expect($lookup->search('  '))->toBe([]);
});

it('treats like wildcards in the search as plain text', function () {
    UserFactory::new()->create(['name' => 'Anna']);

    expect((new ModelLookup(User::class))->search('%'))->toBe([]);
});

it('never returns more rows than the limit and selects two columns only', function () {
    UserFactory::new()->count(ModelLookup::RESULTS_LIMIT + 5)->create(['name' => 'Same name']);

    DB::enableQueryLog();

    $results = (new ModelLookup(User::class, 'name'))->search('Same');

    expect($results)->toHaveCount(ModelLookup::RESULTS_LIMIT);
    expect(DB::getQueryLog())->toHaveCount(1);
    expect(DB::getQueryLog()[0]['query'])->toStartWith('select "id", "name" from "users"')->toContain('limit 50');
});

it('uses the configured label column', function () {
    $user = UserFactory::new()->create(['name' => 'Anna', 'email' => 'zed@example.com']);

    expect((new ModelLookup(User::class, 'email'))->search('zed'))
        ->toBe([$user->getKey() => "zed@example.com (#{$user->getKey()})"]);
});

it('falls back to the key when the table has no label column', function () {
    Schema::create('label_less_records', fn (Blueprint $table) => $table->id());
    $record = LabelLessRecord::query()->create();

    $lookup = new ModelLookup(LabelLessRecord::class);

    expect($lookup->search((string) $record->getKey()))->toBe([$record->getKey() => "#{$record->getKey()}"]);
    expect($lookup->label($record->getKey()))->toBe("#{$record->getKey()}");

    DB::enableQueryLog();

    expect($lookup->search('not a key'))->toBe([]);
    expect(DB::getQueryLog())->toBe([]);
});

it('labels one key, returns the latest key and finds the model', function () {
    $first = UserFactory::new()->create(['name' => 'First']);
    $last = UserFactory::new()->create(['name' => 'Last']);

    $lookup = new ModelLookup(User::class);

    expect($lookup->label($first->getKey()))->toBe("First (#{$first->getKey()})");
    expect($lookup->label(999))->toBeNull();
    expect($lookup->latestKey())->toBe($last->getKey());
    expect($lookup->find($last->getKey())->is($last))->toBeTrue();
});

it('has no latest key on an empty table', function () {
    expect((new ModelLookup(User::class))->latestKey())->toBeNull();
});

it('offers only a few of the newest records before a search', function () {
    UserFactory::new()->count(ModelLookup::PRELOADED_LIMIT + 5)->create();
    $newest = UserFactory::new()->create(['name' => 'Newest']);

    $options = (new ModelLookup(User::class))->latest();

    expect($options)->toHaveCount(ModelLookup::PRELOADED_LIMIT)
        ->and(array_key_first($options))->toBe($newest->getKey())
        ->and($options[$newest->getKey()])->toBe("Newest (#{$newest->getKey()})");
});

it('matches any search against a string key', function () {
    Schema::create('string_key_records', fn (Blueprint $table) => $table->string('id')->primary());
    StringKeyRecord::query()->create(['id' => 'alpha']);

    expect((new ModelLookup(StringKeyRecord::class))->search('alpha'))->toBe(['alpha' => '#alpha']);
});

it('skips rows without a usable key', function () {
    Schema::create('label_less_records', fn (Blueprint $table) => $table->unsignedBigInteger('id')->nullable());
    DB::table('label_less_records')->insert([['id' => null], ['id' => 7]]);

    expect((new ModelLookup(LabelLessRecord::class))->latest())->toBe([7 => '#7']);
});
