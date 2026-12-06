<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews;

use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use InvalidArgumentException;
use TimeZHero\FilamentEmailPreviews\Mailables\MailableDiscovery;
use TimeZHero\FilamentEmailPreviews\Pages\EmailPreviews;
use TimeZHero\FilamentEmailPreviews\Parameters\ModelLookup;

final class FilamentEmailPreviewsPlugin implements Plugin
{
    public const string ID = 'filament-email-previews';

    /** @var array<string, string> */
    private array $directories = [];

    /** @var list<class-string<Mailable>> */
    private array $registered = [];

    /** @var array<class-string<Model>, string> */
    private array $modelLabelColumns = [];

    /** @var array<string, class-string<Mailable>>|null */
    private ?array $mailables = null;

    private bool|string|Closure|null $authorization = null;

    public static function make(): self
    {
        return app(self::class);
    }

    public static function get(): self
    {
        /** @var self $plugin */
        $plugin = filament(self::ID);

        return $plugin;
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        $panel->pages([
            EmailPreviews::class,
        ]);
    }

    public function boot(Panel $panel): void {}

    /**
     * Without a call, `app/Mail` is scanned under the application namespace.
     */
    public function discoverMailables(string $in, string $for): self
    {
        $this->directories[$in] = $for;
        $this->mailables = null;

        return $this;
    }

    /**
     * @param  list<class-string>  $mailables
     */
    public function mailables(array $mailables): self
    {
        foreach ($mailables as $mailable) {
            if (! MailableDiscovery::isPreviewable($mailable)) {
                throw new InvalidArgumentException("[{$mailable}] is not an instantiable mailable.");
            }

            $this->registered[] = $mailable;
        }

        $this->mailables = null;

        return $this;
    }

    /**
     * The column shown and searched in the select of a model parameter. Pick an indexed one.
     *
     * @param  class-string<Model>  $modelClass
     */
    public function modelLabelColumn(string $modelClass, string $column): self
    {
        $this->modelLabelColumns[$modelClass] = $column;

        return $this;
    }

    /**
     * Who may open the previews. Never called, they are reachable in the local environment only.
     *
     * @param  bool|string|(Closure(): bool)  $condition  true for every panel user, an ability name checked on the panel user, or a callback
     */
    public function authorize(bool|string|Closure $condition = true): self
    {
        $this->authorization = $condition;

        return $this;
    }

    public function isAuthorized(): bool
    {
        if ($this->authorization === null) {
            return app()->isLocal();
        }

        if (is_bool($this->authorization)) {
            return $this->authorization;
        }

        if ($this->authorization instanceof Closure) {
            return (bool) app()->call($this->authorization);
        }

        $user = filament()->auth()->user();

        return $user instanceof Authorizable && $user->can($this->authorization);
    }

    /**
     * @return array<string, class-string<Mailable>>
     */
    public function getMailables(): array
    {
        if ($this->mailables !== null) {
            return $this->mailables;
        }

        $directories = $this->directories === []
            ? [app_path('Mail') => app()->getNamespace().'Mail']
            : $this->directories;

        $classes = $this->registered;

        foreach ($directories as $directory => $namespace) {
            $classes = [...$classes, ...MailableDiscovery::in($directory, $namespace)];
        }

        $this->mailables = [];

        foreach (array_unique($classes) as $class) {
            $this->mailables[MailableDiscovery::keyFor($class)] = $class;
        }

        return $this->mailables;
    }

    /**
     * @return class-string<Mailable>|null
     */
    public function findMailable(string $key): ?string
    {
        return $this->getMailables()[$key] ?? null;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function modelLookup(string $modelClass): ModelLookup
    {
        return new ModelLookup($modelClass, $this->modelLabelColumns[$modelClass] ?? null);
    }
}
