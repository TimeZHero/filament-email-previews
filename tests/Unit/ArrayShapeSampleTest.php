<?php

declare(strict_types=1);

use TimeZHero\FilamentEmailPreviews\Parameters\ArrayShapeSample;

it('builds a sample from the documented shape', function (?string $type, array $expected) {
    expect(ArrayShapeSample::for($type))->toBe($expected);
})->with([
    'no docblock' => [null, []],
    'bare array' => ['array', []],
    'bare collection' => ['Collection', []],
    'list of undocumented arrays' => ['list<array>', [[]]],
    'list of mixed' => ['array<int, mixed>', []],
    'list of strings' => ['list<string>', ['lorem_ipsum']],
    'indexed array' => ['array<int, string>', ['lorem_ipsum']],
    'short list syntax' => ['int[]', [1]],
    'collection' => ['Collection<int, string>', ['lorem_ipsum']],
    'map' => ['array<string, int>', ['lorem' => 1]],
    'list of objects' => [
        'list<array{title: string, views: int, ratio?: float, live: bool}>',
        [['title' => 'lorem_ipsum', 'views' => 1, 'ratio' => 1.5, 'live' => true]],
    ],
    'unkeyed shape' => ['array{string, int}', ['lorem_ipsum', 1]],
    'nested' => [
        'array{author: array{name: string, tags: list<string>}, total: int}',
        ['author' => ['name' => 'lorem_ipsum', 'tags' => ['lorem_ipsum']], 'total' => 1],
    ],
    'nullable and union' => ['?array<int, string|int>', ['lorem_ipsum']],
    'unknown types' => ['list<SomeClass>', []],
    'unknown key type in a shape' => ['array{owner: SomeClass, total: int}', ['owner' => null, 'total' => 1]],
    'not an array at all' => ['string', []],
    'malformed' => ['array{title: string', []],
]);
