<?php

use Coolsam\Flatpickr\Enums\FlatpickrTheme;
use Coolsam\Flatpickr\Tests\Support\RangeEndTestForm;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\ViewErrorBag;

it('ships every theme stylesheet', function (FlatpickrTheme $theme) {
    expect($theme->getPath())->toBeFile();
})->with(FlatpickrTheme::cases());

it('builds the default theme without any of Filament\'s own styles', function () {
    $css = file_get_contents(FlatpickrTheme::DEFAULT->getPath());

    expect(strlen($css))->toBeLessThan(50_000)
        ->and($css)->toContain('.flatpickr-calendar')
        // Package-owned .fi-fo-flatpickr-* classes are fine; reject Filament core leaks.
        ->and($css)->not->toMatch('/\.fi-(?!fo-flatpickr)[a-z]/')
        ->and($css)->not->toMatch('/(^|[},])\.hidden\b/')
        ->and($css)->not->toContain('@layer theme')
        ->and($css)->not->toContain('@layer base');
});

it('reads the theme from config as an enum or a string', function (mixed $configured, FlatpickrTheme $expected) {
    config()->set('flatpickr.theme', $configured);

    expect(FlatpickrTheme::fromConfig())->toBe($expected);
})->with([
    'enum' => [FlatpickrTheme::DARK, FlatpickrTheme::DARK],
    'string' => ['material_blue', FlatpickrTheme::MATERIAL_BLUE],
    'unknown string' => ['neon', FlatpickrTheme::DEFAULT],
    'null' => [null, FlatpickrTheme::DEFAULT],
]);

it('registers the configured theme once as a Filament stylesheet after the base styles', function () {
    $ids = collect(FilamentAsset::getStyles(['coolsam/flatpickr']))
        ->map(fn ($style) => $style->getId())
        ->values()
        ->all();

    $theme = collect(FilamentAsset::getStyles(['coolsam/flatpickr']))
        ->first(fn ($style) => $style->getId() === 'flatpickr-theme');

    expect($ids)->toBe(['flatpickr-styles', 'flatpickr-theme'])
        ->and($theme->getPath())->toBe(FlatpickrTheme::fromConfig()->getPath());
});

it('does not link the theme stylesheet from inside each field', function () {
    view()->share('errors', new ViewErrorBag);

    [, $field] = RangeEndTestForm::mount();

    $html = $field->toHtml();

    expect($html)->not->toContain('<link')
        ->and($html)->not->toContain('vendor/flatpickr/themes')
        ->and($html)->toContain('flatpickr-theme.css');
});

it('returns theme asset urls for every supported theme', function () {
    foreach (FlatpickrTheme::cases() as $theme) {
        expect($theme->getAsset())->toContain("themes/{$theme->value}.css");
    }
});

it('returns an empty asset url when theme asset generation fails', function () {
    $theme = FlatpickrTheme::DEFAULT;

    app()->instance('url', new class
    {
        public function asset(string $path): string
        {
            throw new RuntimeException('asset unavailable');
        }
    });

    expect($theme->getAsset())->toBe('');
});
