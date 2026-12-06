<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Parameters;

use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;
use UnitEnum;

final class ParameterField
{
    public static function for(MailableParameter $parameter): Field
    {
        $name = $parameter->name();

        $field = match ($parameter->kind) {
            ParameterKind::Model => self::modelSelect($parameter),
            ParameterKind::Enum => Select::make($name)->options(self::enumOptions($parameter)),
            ParameterKind::Boolean => Toggle::make($name)->inline(false),
            ParameterKind::Integer => TextInput::make($name)->integer(),
            ParameterKind::Float => TextInput::make($name)->numeric(),
            ParameterKind::DateTime => DateTimePicker::make($name),
            ParameterKind::Json => CodeEditor::make($name)
                ->language(Language::Json)
                ->json()
                ->helperText($parameter->documentedType()),
            ParameterKind::Text, ParameterKind::Container => TextInput::make($name),
        };

        return $field
            ->default(fn (): int|string|float|null => self::sample($parameter))
            ->label(Str::headline($name))
            ->required($parameter->isRequired());
    }

    /**
     * Constructor defaults are not used: they are mostly empty values, an edge case to try by clearing the field.
     */
    private static function sample(MailableParameter $parameter): int|string|float|null
    {
        return match ($parameter->kind) {
            ParameterKind::Model => self::modelLookup($parameter)->latestKey(),
            ParameterKind::Enum => array_key_first(self::enumOptions($parameter)),
            ParameterKind::Integer => 1,
            ParameterKind::Float => 1.5,
            ParameterKind::DateTime => now()->startOfMinute()->toDateTimeString(),
            ParameterKind::Json => (string) json_encode(
                ArrayShapeSample::for($parameter->documentedType()),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            ),
            ParameterKind::Text => '{{ '.Str::snake($parameter->name()).' }}',
            ParameterKind::Boolean, ParameterKind::Container => null,
        };
    }

    private static function modelSelect(MailableParameter $parameter): Select
    {
        $lookup = self::modelLookup($parameter);

        return Select::make($parameter->name())
            ->searchable()
            ->options(fn (): array => $lookup->latest())
            ->optionsLimit(ModelLookup::RESULTS_LIMIT)
            ->getSearchResultsUsing(fn (string $search): array => $lookup->search($search))
            ->getOptionLabelUsing(fn (int|string|null $value): ?string => $value === null ? null : $lookup->label($value));
    }

    private static function modelLookup(MailableParameter $parameter): ModelLookup
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = $parameter->type;

        return FilamentEmailPreviewsPlugin::get()->modelLookup($modelClass);
    }

    /**
     * @return array<int|string, string>
     */
    private static function enumOptions(MailableParameter $parameter): array
    {
        /** @var class-string<UnitEnum> $enumClass */
        $enumClass = $parameter->type;

        return EnumCases::options($enumClass);
    }
}
