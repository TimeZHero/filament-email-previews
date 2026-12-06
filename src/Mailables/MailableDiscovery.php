<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Mailables;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Str;
use ReflectionClass;
use Symfony\Component\Finder\Finder;

final class MailableDiscovery
{
    /**
     * @return list<class-string<Mailable>>
     */
    public static function in(string $directory, string $namespace): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $mailables = [];

        foreach (Finder::create()->files()->name('*.php')->in($directory)->sortByName() as $file) {
            $class = Str::of($file->getRelativePathname())
                ->beforeLast('.php')
                ->replace('/', '\\')
                ->prepend(Str::finish($namespace, '\\'))
                ->toString();

            if (self::isPreviewable($class)) {
                $mailables[] = $class;
            }
        }

        return $mailables;
    }

    /**
     * @phpstan-assert-if-true class-string<Mailable> $class
     */
    public static function isPreviewable(string $class): bool
    {
        if (! class_exists($class)) {
            return false;
        }

        if (! is_subclass_of($class, Mailable::class)) {
            return false;
        }

        return (new ReflectionClass($class))->isInstantiable();
    }

    public static function keyFor(string $class): string
    {
        return Str::kebab(str_replace('\\', ' ', $class));
    }
}
