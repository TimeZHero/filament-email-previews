<?php

declare(strict_types=1);

it('loads the package views', function () {
    expect(view()->exists('filament-email-previews::preview-frame'))->toBeTrue();
});
