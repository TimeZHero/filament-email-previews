<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews;

use Illuminate\Support\ServiceProvider;

class FilamentEmailPreviewsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-email-previews');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/filament-email-previews'),
        ], ['filament-email-previews', 'filament-email-previews-views']);
    }
}
