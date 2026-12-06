<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

use BackedEnum;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Form state identifies a case by its backing value, or by its name for a pure enum.
 */
final class EnumCases
{
    /**
     * @param  class-string<UnitEnum>  $enumClass
     * @return array<int|string, string>
     */
    public static function options(string $enumClass): array
    {
        $options = [];

        foreach ($enumClass::cases() as $case) {
            $label = $case instanceof HasLabel ? $case->getLabel() : null;

            $options[self::key($case)] = is_string($label) ? $label : Str::headline($case->name);
        }

        return $options;
    }

    /**
     * @param  class-string<UnitEnum>  $enumClass
     */
    public static function find(string $enumClass, int|string $key): ?UnitEnum
    {
        return array_find(
            $enumClass::cases(),
            fn (UnitEnum $case): bool => (string) self::key($case) === (string) $key,
        );
    }

    private static function key(UnitEnum $case): int|string
    {
        return $case instanceof BackedEnum ? $case->value : $case->name;
    }
}
