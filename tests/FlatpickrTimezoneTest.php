<?php

use Coolsam\Flatpickr\Forms\Components\Flatpickr;
use Coolsam\Flatpickr\Tests\Support\StatefulFlatpickr;
use Illuminate\Support\Carbon;

beforeEach(function () {
    config(['app.timezone' => 'UTC']);
    Carbon::setTestNow(Carbon::parse('2026-12-05 12:00:00', 'UTC'));
});

it('shows a stored date-time in the field timezone', function () {
    $component = StatefulFlatpickr::make('starts_at')->time()->format('Y-m-d H:i')->timezone('Africa/Nairobi');

    $component->hydrateFlatpickr($component, Carbon::parse('2026-12-05 09:00:00', 'UTC'));

    expect($component->hydratedState)->toBe('2026-12-05 12:00');
});

it('shows a stored date-time string in the field timezone', function () {
    $component = StatefulFlatpickr::make('starts_at')->time()->format('Y-m-d H:i')->timezone('Africa/Nairobi');

    $component->hydrateFlatpickr($component, '2026-12-05 09:00');

    expect($component->hydratedState)->toBe('2026-12-05 12:00');
});

it('saves a date-time entered in the field timezone in the app timezone', function () {
    $component = Flatpickr::make('starts_at')->time()->format('Y-m-d H:i')->timezone('Africa/Nairobi');

    $result = Flatpickr::dehydrateFlatpickr($component, '2026-12-05 12:00');

    expect($result->getTimezone()->getName())->toBe('UTC')
        ->and($result->format('Y-m-d H:i'))->toBe('2026-12-05 09:00');
});

it('saves an unchanged date-time as the value it was loaded from', function () {
    $stored = Carbon::parse('2026-12-05 09:00:00', 'UTC');

    foreach (['Africa/Nairobi', 'America/New_York', 'Asia/Kolkata'] as $timezone) {
        $component = StatefulFlatpickr::make('starts_at')->time()->format('Y-m-d H:i')->timezone($timezone);
        $component->hydrateFlatpickr($component, $stored);

        $saved = Flatpickr::dehydrateFlatpickr($component, $component->hydratedState);

        expect($saved->format('Y-m-d H:i:s T'))->toBe('2026-12-05 09:00:00 UTC');
    }
});

it('saves an unchanged time as the value it was loaded from', function () {
    $component = StatefulFlatpickr::make('starts_at')->timePicker()->format('H:i')->timezone('Africa/Nairobi');

    $component->hydrateFlatpickr($component, '09:00');

    expect($component->hydratedState)->toBe('12:00')
        ->and(Flatpickr::dehydrateFlatpickr($component, $component->hydratedState))->toBe('09:00');
});

it('saves range dates in the app timezone', function () {
    $component = Flatpickr::make('range')->rangePicker()->time()->format('Y-m-d H:i')->timezone('Africa/Nairobi');

    expect(Flatpickr::dehydrateFlatpickr($component, '2026-12-05 12:00 to 2026-12-06 12:00'))
        ->toBe(['2026-12-05 09:00', '2026-12-06 09:00']);
});

it('does not move a date-only value to another day in either direction', function () {
    foreach (['America/New_York', 'Pacific/Kiritimati'] as $timezone) {
        $component = StatefulFlatpickr::make('day')->format('Y-m-d')->timezone($timezone);

        $component->hydrateFlatpickr($component, Carbon::parse('2026-12-05 00:00:00', 'UTC'));

        expect($component->hydratedState)->toBe('2026-12-05')
            ->and(Flatpickr::dehydrateFlatpickr($component, '2026-12-05')->format('Y-m-d H:i:s T'))->toBe('2026-12-05 00:00:00 UTC');
    }
});

it('does not mutate the stored carbon instance', function () {
    $stored = Carbon::parse('2026-12-05 09:00:00', 'UTC');
    $component = StatefulFlatpickr::make('starts_at')->time()->format('Y-m-d H:i')->timezone('Africa/Nairobi');

    $component->hydrateFlatpickr($component, $stored);

    expect($stored->getTimezone()->getName())->toBe('UTC');
});
