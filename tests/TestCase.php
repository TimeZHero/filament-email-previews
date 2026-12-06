<?php

declare(strict_types=1);

namespace TimeZHero\FilamentEmailPreviews\Tests;

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Concerns\WithWorkbench;
use Orchestra\Testbench\TestCase as Orchestra;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsPlugin;
use TimeZHero\FilamentEmailPreviews\FilamentEmailPreviewsServiceProvider;
use TimeZHero\FilamentEmailPreviews\Tests\Fixtures\AdminPanelProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;
    use WithWorkbench;

    protected $enablesPackageDiscoveries = true;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function getPackageProviders($app): array
    {
        return [
            FilamentEmailPreviewsServiceProvider::class,
            AdminPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function allowPreviews(): void
    {
        FilamentEmailPreviewsPlugin::get()->authorize(fn (): bool => true);
    }

    /**
     * Filament's form testing helpers do nothing outside the testing environment: use allowPreviews() to fill forms.
     */
    protected function actAsLocalEnvironment(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');
    }
}
