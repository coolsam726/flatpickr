<?php

use Coolsam\Flatpickr\Forms\Components\Flatpickr;

it('translates flatpickr tokens to php tokens', function (string $flatpickr, string $php) {
    expect(Flatpickr::flatpickrFormatToPhp($flatpickr))->toBe($php);
})->with([
    'date' => ['Y-m-d', 'Y-m-d'],
    'seconds' => ['H:i:S', 'H:i:s'],
    'unpadded seconds' => ['H:i:s', 'H:i:s'],
    'twelve hours' => ['h:i K', 'g:i A'],
    'padded twelve hours' => ['G:i K', 'h:i A'],
    'day with suffix' => ['F J, Y', 'F jS, Y'],
    'escaped literal' => ['Y-m-d\TH:i', 'Y-m-d\TH:i'],
    'unescaped literal letter' => ['d \o\f F', 'd \o\f F'],
    'letter that is a php token' => ['Y-m-d T H:i', 'Y-m-d \T H:i'],
    'php modifiers' => ['Y|m!d', 'Y\|m\!d'],
]);

it('strips a leading reset modifier from the configured format', function () {
    expect(Flatpickr::make('d')->format('!Y-m-d')->getPhpFormat())->toBe('Y-m-d');
});

it('formats dehydrated values with seconds instead of an ordinal suffix', function () {
    $component = Flatpickr::make('dates')->multiplePicker()->time()->seconds()->format('Y-m-d H:i:S');

    expect(Flatpickr::dehydrateFlatpickr($component, '2026-12-23 14:05:30'))->toBe(['2026-12-23 14:05:30']);
});

it('dehydrates a time picker with seconds', function () {
    $component = Flatpickr::make('start_time')->timePicker()->seconds();

    expect(Flatpickr::dehydrateFlatpickr($component, '14:05:30'))->toBe('14:05:30');
});

it('dehydrates a twelve-hour time picker', function () {
    $component = Flatpickr::make('start_time')->timePicker()->format('h:i K');

    expect(Flatpickr::dehydrateFlatpickr($component, '9:30 PM'))->toBe('21:30');
});
