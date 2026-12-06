<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Illuminate\Mail\Mailable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Throwable;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;
use TimeZHero\FilamentEmailPreviews\Mailables\EmailPreview;
use TimeZHero\FilamentEmailPreviews\Mailables\MailablePreviewer;
use TimeZHero\FilamentEmailPreviews\Parameters\MailableParameter;
use TimeZHero\FilamentEmailPreviews\Parameters\ParameterField;
use TimeZHero\FilamentEmailPreviews\Parameters\ParameterKind;

/**
 * @property-read Schema $form
 */
class EmailPreviews extends Page implements HasTable
{
    use InteractsWithTable;

    public const string RENDERED_EVENT = 'email-preview-rendered';

    public const int MAILABLES_PER_PAGE = 10;

    private const int LIVE_DEBOUNCE_MILLISECONDS = 500;

    private const int PARAMETER_GRID_COLUMNS = 6;

    private const int FIELD_COLUMN_SPAN = 2;

    private const int JSON_EDITOR_COLUMN_SPAN = 3;

    protected static ?string $slug = 'email-previews';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    /**
     * Client-writable: always resolve it through the plugin.
     */
    #[Url]
    public ?string $mailable = null;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /**
     * Protected, like the flag below: neither the HTML nor the failure may join the Livewire state sent to the browser.
     */
    protected ?EmailPreview $initialPreview = null;

    protected bool $renderFailed = false;

    public static function canAccess(): bool
    {
        return FilamentEmailPreviewsPlugin::get()->isAuthorized();
    }

    public static function getNavigationLabel(): string
    {
        return __('Email previews');
    }

    public function getTitle(): string
    {
        return __('Email previews');
    }

    public function getHeading(): string
    {
        return '';
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if ($this->mailable === null) {
            return;
        }

        $mailableClass = $this->selectedMailableClass() ?? abort(404);

        $this->form->fill();
        $this->initialPreview = $this->buildPreview($mailableClass, reportInvalidState: false);
    }

    public function selectMailable(string $key): void
    {
        $mailableClass = FilamentEmailPreviewsPlugin::get()->findMailable($key) ?? abort(404);

        $this->mailable = $key;
        $this->data = [];
        $this->form->fill();

        $this->dispatchPreview($this->buildPreview($mailableClass, reportInvalidState: false));
    }

    public function updatedData(): void
    {
        $mailableClass = $this->selectedMailableClass();

        if ($mailableClass === null) {
            return;
        }

        $this->dispatchPreview($this->buildPreview($mailableClass, reportInvalidState: true));
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (int $page, int $recordsPerPage): LengthAwarePaginator => $this->records($page, $recordsPerPage))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Email templates'))
                    ->tooltip(fn (array $record): string => $record['class'])
                    ->wrap()
                    ->weight(fn (array $record): ?FontWeight => $this->isSelected($record) ? FontWeight::Bold : null)
                    ->color(fn (array $record): ?string => $this->isSelected($record) ? 'primary' : null),
            ])
            ->recordAction('selectMailable')
            ->paginated([self::MAILABLES_PER_PAGE])
            ->paginationMode(PaginationMode::Simple)
            ->emptyStateHeading(__('No mailables found'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(fn (): array => $this->parameterComponents())
            ->columns(['default' => 1, 'md' => 2, 'xl' => self::PARAMETER_GRID_COLUMNS])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 4])->schema([
                EmbeddedTable::make()->columnSpan(1),
                Group::make([
                    ...$this->parameterSection(),
                    // @phpstan-ignore argument.type (the namespaced package view is registered at runtime)
                    View::make('filament-email-previews::preview-frame')->viewData([
                        'preview' => $this->initialPreview,
                        'failed' => $this->renderFailed,
                        'event' => self::RENDERED_EVENT,
                    ]),
                ])->columnSpan(['default' => 1, 'lg' => 3]),
            ]),
        ]);
    }

    /**
     * @return list<Component>
     */
    private function parameterSection(): array
    {
        $mailableClass = $this->selectedMailableClass();

        if ($mailableClass === null) {
            return [
                EmptyState::make(__('Select an email'))
                    ->description(__('It is rendered when you pick it from the list.'))
                    ->icon(Heroicon::OutlinedEnvelope),
            ];
        }

        return [
            Section::make(__('Parameters'))
                ->id('email-preview-parameters')
                ->key("parameters-{$this->mailable}")
                ->compact()
                ->collapsible()
                ->persistCollapsed()
                ->schema([EmbeddedSchema::make('form')]),
        ];
    }

    /**
     * @return list<Component>
     */
    private function parameterComponents(): array
    {
        $mailableClass = $this->selectedMailableClass();

        if ($mailableClass === null) {
            return [];
        }

        $components = [];
        $jsonEditors = [];

        foreach (MailableParameter::allFor($mailableClass) as $parameter) {
            if (! $parameter->hasField()) {
                $components[] = Text::make(__(':parameter (:type) is resolved by the service container.', [
                    'parameter' => $parameter->name(),
                    'type' => class_basename($parameter->type),
                ]))->columnSpan(['xl' => self::FIELD_COLUMN_SPAN]);

                continue;
            }

            $field = ParameterField::for($parameter)->live(debounce: self::LIVE_DEBOUNCE_MILLISECONDS);

            if ($parameter->kind === ParameterKind::Json) {
                $jsonEditors[] = $field->columnSpan(['xl' => self::JSON_EDITOR_COLUMN_SPAN]);

                continue;
            }

            $components[] = $field->columnSpan(['xl' => self::FIELD_COLUMN_SPAN]);
        }

        if ($components === [] && $jsonEditors === []) {
            return [Text::make(__('This email takes no parameters.'))->columnSpanFull()];
        }

        return [...$components, ...$jsonEditors];
    }

    /**
     * @param  class-string<Mailable>  $mailableClass
     */
    private function buildPreview(string $mailableClass, bool $reportInvalidState): ?EmailPreview
    {
        $this->renderFailed = false;

        try {
            /** @var array<string, mixed> $state */
            $state = $this->form->getState();
        } catch (ValidationException $exception) {
            if ($reportInvalidState) {
                throw $exception;
            }

            $this->resetValidation();

            return null;
        }

        try {
            return app(MailablePreviewer::class)->render($mailableClass, $state);
        } catch (Throwable) {
            $this->renderFailed = true;

            return null;
        }
    }

    private function dispatchPreview(?EmailPreview $preview): void
    {
        $this->dispatch(
            self::RENDERED_EVENT,
            subject: $preview?->subject,
            html: $preview?->html,
            failed: $this->renderFailed,
        );
    }

    /**
     * @return LengthAwarePaginator<string, array{key: string, name: string, class: class-string<Mailable>}>
     */
    private function records(int $page, int $recordsPerPage): LengthAwarePaginator
    {
        $mailables = FilamentEmailPreviewsPlugin::get()->getMailables();
        $records = [];

        foreach (array_slice($mailables, ($page - 1) * $recordsPerPage, $recordsPerPage, preserve_keys: true) as $key => $mailableClass) {
            $records[$key] = [
                'key' => $key,
                'name' => Str::headline(class_basename($mailableClass)),
                'class' => $mailableClass,
            ];
        }

        return new LengthAwarePaginator($records, count($mailables), $recordsPerPage, $page);
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function isSelected(array $record): bool
    {
        return $this->mailable !== null && $record['key'] === $this->mailable;
    }

    /**
     * @return class-string<Mailable>|null
     */
    private function selectedMailableClass(): ?string
    {
        if ($this->mailable === null) {
            return null;
        }

        return FilamentEmailPreviewsPlugin::get()->findMailable($this->mailable);
    }
}
