<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Enumerable;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;
use UnitEnum;

final class ParameterCaster
{
    public static function cast(MailableParameter $parameter, mixed $state): mixed
    {
        if (! is_scalar($state) || $state === '') {
            return $parameter->defaultValue();
        }

        return match ($parameter->kind) {
            ParameterKind::Model => self::model($parameter->type, is_int($state) ? $state : (string) $state),
            ParameterKind::Enum => self::enumCase($parameter->type, is_int($state) ? $state : (string) $state),
            ParameterKind::Boolean => (bool) $state,
            ParameterKind::Integer => (int) $state,
            ParameterKind::Float => (float) $state,
            ParameterKind::DateTime => self::dateTime($parameter->type, (string) $state),
            ParameterKind::Json => self::decoded($parameter->type, (string) $state),
            ParameterKind::Text, ParameterKind::Container => (string) $state,
        };
    }

    private static function model(string $type, int|string $key): Model
    {
        /** @var class-string<Model> $type */
        return FilamentEmailPreviewsPlugin::get()->modelLookup($type)->find($key);
    }

    private static function enumCase(string $type, int|string $key): ?UnitEnum
    {
        /** @var class-string<UnitEnum> $type */
        return EnumCases::find($type, $key);
    }

    private static function dateTime(string $type, string $state): DateTimeInterface
    {
        if (interface_exists($type)) {
            return Carbon::parse($state);
        }

        /** @var class-string<DateTimeInterface> $type */
        return new $type($state);
    }

    /**
     * @return array<array-key, mixed>|Enumerable<array-key, mixed>
     */
    private static function decoded(string $type, string $state): array|Enumerable
    {
        $decoded = (array) json_decode($state, associative: true, flags: JSON_THROW_ON_ERROR);

        if (! is_a($type, Enumerable::class, true)) {
            return $decoded;
        }

        if (interface_exists($type)) {
            return collect($decoded);
        }

        return new $type($decoded);
    }
}
