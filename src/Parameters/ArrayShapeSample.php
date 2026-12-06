<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

/**
 * Builds a sample value from a docblock type such as `list<array{title: string, views: int}>`.
 * Best effort on purpose: where the element type is unknown or undocumented the sample is empty, never a guess.
 */
final class ArrayShapeSample
{
    /**
     * No spaces, so that it also works where the string ends up in a URL.
     */
    public const string TEXT = 'lorem_ipsum';

    private const string MAP_KEY = 'lorem';

    private const array INTEGER_TYPES = ['int', 'integer', 'positive-int', 'non-negative-int'];

    /**
     * @return array<array-key, mixed>
     */
    public static function for(?string $documentedType): array
    {
        $sample = self::sample($documentedType ?? 'array');

        return is_array($sample)
            ? $sample
            : [];
    }

    private static function sample(string $type): mixed
    {
        $type = ltrim(self::split($type, '|')[0], '?');

        if (str_ends_with($type, '[]')) {
            return self::generic([substr($type, 0, -2)]);
        }

        if (preg_match('/^array\{(.*)\}$/s', $type, $matches) === 1) {
            return self::shape($matches[1]);
        }

        if (preg_match('/^[\w\\\\-]+<(.+)>$/s', $type, $matches) === 1) {
            return self::generic(self::split($matches[1], ','));
        }

        return match (true) {
            in_array($type, self::INTEGER_TYPES, true) => 1,
            $type === 'float' => 1.5,
            in_array($type, ['bool', 'boolean', 'true'], true) => true,
            $type === 'false' => false,
            $type === 'null' => null,
            in_array($type, ['string', 'non-empty-string'], true) => self::TEXT,
            in_array($type, ['array', 'list', 'iterable'], true), str_ends_with($type, 'Collection') => [],
            default => null,
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function shape(string $entries): array
    {
        $sample = [];

        foreach (self::split($entries, ',') as $entry) {
            $parts = self::split($entry, ':');

            if (count($parts) < 2) {
                $sample[] = self::sample($entry);

                continue;
            }

            $key = trim(rtrim(array_shift($parts), '?'), '\'" ');

            $sample[$key] = self::sample(implode(':', $parts));
        }

        return $sample;
    }

    /**
     * @param  non-empty-list<string>  $arguments  the key type and the value type, or the value type alone
     * @return array<array-key, mixed>
     */
    private static function generic(array $arguments): array
    {
        $valueSample = self::sample($arguments[count($arguments) - 1]);

        if ($valueSample === null) {
            return [];
        }

        if (count($arguments) > 1 && str_contains($arguments[0], 'string')) {
            return [self::MAP_KEY => $valueSample];
        }

        return [$valueSample];
    }

    /**
     * Splits on a separator, ignoring the ones nested inside `<>`, `{}` or `()`.
     *
     * @return non-empty-list<string>
     */
    private static function split(string $type, string $separator): array
    {
        $parts = [];
        $current = '';
        $depth = 0;

        foreach (mb_str_split($type) as $character) {
            if (in_array($character, ['<', '{', '('], true)) {
                $depth++;
            }

            if (in_array($character, ['>', '}', ')'], true)) {
                $depth--;
            }

            if ($character === $separator && $depth === 0) {
                $parts[] = trim($current);
                $current = '';

                continue;
            }

            $current .= $character;
        }

        $parts[] = trim($current);

        return $parts;
    }
}
