<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests\Fixtures;

use Filament\Panel;
use Filament\PanelProvider;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugins([
                FilamentEmailPreviewsPlugin::make()->discoverMailables(
                    in: __DIR__.'/Mail',
                    for: 'TimeZHero\\FilamentEmailPreviews\\Tests\\Fixtures\\Mail',
                ),
            ]);
    }
}
