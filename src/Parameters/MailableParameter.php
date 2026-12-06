<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Enumerable;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

final readonly class MailableParameter
{
    public string $type;

    public ParameterKind $kind;

    public function __construct(private ReflectionParameter $parameter)
    {
        $this->type = $this->resolveType();
        $this->kind = $this->resolveKind();
    }

    /**
     * @param  class-string<Mailable>  $mailableClass
     * @return list<self>
     */
    public static function allFor(string $mailableClass): array
    {
        $constructor = (new ReflectionClass($mailableClass))->getConstructor();

        return array_map(
            fn (ReflectionParameter $parameter): self => new self($parameter),
            $constructor?->getParameters() ?? [],
        );
    }

    public function name(): string
    {
        return $this->parameter->getName();
    }

    /**
     * Parameters without a field are left to the service container.
     */
    public function hasField(): bool
    {
        return $this->kind !== ParameterKind::Container;
    }

    public function isRequired(): bool
    {
        if ($this->kind === ParameterKind::Boolean) {
            return false;
        }

        if ($this->parameter->isDefaultValueAvailable()) {
            return false;
        }

        return ! $this->parameter->allowsNull();
    }

    public function defaultValue(): mixed
    {
        return $this->parameter->isDefaultValueAvailable()
            ? $this->parameter->getDefaultValue()
            : null;
    }

    /**
     * The `@param` type of the constructor docblock: the only place the shape of an array is written down.
     */
    public function documentedType(): ?string
    {
        $docblock = (string) $this->parameter->getDeclaringFunction()->getDocComment();
        $pattern = '/@param\s+(.+?)\s+\$'.preg_quote($this->name(), '/').'\b/';

        return preg_match($pattern, $docblock, $matches) === 1
            ? $matches[1]
            : null;
    }

    /**
     * A union resolves to its first member, an untyped parameter to a string.
     */
    private function resolveType(): string
    {
        $type = $this->parameter->getType();

        if ($type instanceof ReflectionUnionType) {
            $type = collect($type->getTypes())->first(
                fn (mixed $member): bool => $member instanceof ReflectionNamedType && $member->getName() !== 'null',
            );
        }

        return $type instanceof ReflectionNamedType
            ? $type->getName()
            : 'string';
    }

    private function resolveKind(): ParameterKind
    {
        if ($this->parameter->isVariadic()) {
            return ParameterKind::Container;
        }

        return match (true) {
            is_subclass_of($this->type, Model::class) => ParameterKind::Model,
            enum_exists($this->type) => ParameterKind::Enum,
            is_a($this->type, DateTimeInterface::class, true) => ParameterKind::DateTime,
            is_a($this->type, Enumerable::class, true) => ParameterKind::Json,
            class_exists($this->type), interface_exists($this->type) => ParameterKind::Container,
            default => ParameterKind::fromBuiltin($this->type),
        };
    }
}
