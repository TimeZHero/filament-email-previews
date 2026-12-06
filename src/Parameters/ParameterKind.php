<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

enum ParameterKind
{
    case Model;
    case Enum;
    case Boolean;
    case Integer;
    case Float;
    case DateTime;
    case Json;
    case Text;
    case Container;

    public static function fromBuiltin(string $type): self
    {
        return match ($type) {
            'bool' => self::Boolean,
            'int' => self::Integer,
            'float' => self::Float,
            'array', 'iterable' => self::Json,
            default => self::Text,
        };
    }
}
