<?php

use Coolsam\Flatpickr\Forms\Components\Flatpickr;
use Illuminate\Support\Facades\Validator;

it('registers a date rule for single date fields', function () {
    $component = Flatpickr::make('date')->format('Y-m-d');

    $rules = validationRulesFor($component);

    expect(Validator::make(['date' => '2024-06-15'], ['date' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['date' => 'not-a-date'], ['date' => $rules])->fails())->toBeTrue();
});

it('accepts a value in the field format that the date rule would read as month first', function () {
    $rules = validationRulesFor(Flatpickr::make('date')->format('d/m/Y'));

    expect(Validator::make(['date' => '23/12/2026'], ['date' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['date' => '31/02/2026'], ['date' => $rules])->fails())->toBeTrue();
});

it('accepts a value in a field format that contains a comma', function () {
    $rules = validationRulesFor(Flatpickr::make('date')->format('F j, Y'));

    expect(Validator::make(['date' => 'December 23, 2026'], ['date' => $rules])->passes())->toBeTrue();
});

it('does not register the date rule for range pickers', function () {
    $component = Flatpickr::make('range')->rangePicker()->format('Y-m-d');

    expect(validationRulesFor($component))->not->toContain('date');
});

it('validates multiple picker values as dates', function () {
    $component = Flatpickr::make('dates')
        ->multiplePicker()
        ->format('Y-m-d')
        ->conjunction(',');

    $rules = validationRulesFor($component);
    $closureRule = collect($rules)->first(fn ($rule) => $rule instanceof Closure);

    expect($closureRule)->toBeInstanceOf(Closure::class);

    $validator = Validator::make(
        ['dates' => '2024-06-01,not-a-date'],
        ['dates' => [$closureRule]],
    );

    expect($validator->fails())->toBeTrue();
});

it('validates range picker values as dates', function () {
    $component = Flatpickr::make('range')
        ->rangePicker()
        ->format('Y-m-d');

    $rules = validationRulesFor($component);
    $closureRule = collect($rules)->first(fn ($rule) => $rule instanceof Closure);

    expect($closureRule)->toBeInstanceOf(Closure::class);

    $validator = Validator::make(
        ['range' => '2024-06-01 to invalid'],
        ['range' => [$closureRule]],
    );

    expect($validator->fails())->toBeTrue();
});

it('registers min and max date rules for single date fields', function () {
    $component = Flatpickr::make('date')
        ->format('Y-m-d')
        ->minDate('2024-01-01')
        ->maxDate('2024-12-31');

    $rules = collect(validationRulesFor($component))
        ->filter(fn ($rule) => is_string($rule))
        ->values()
        ->all();

    expect($rules)->toContain('after_or_equal:2024-01-01')
        ->and($rules)->toContain('before_or_equal:2024-12-31');
});

it('does not register min and max date rules for range pickers', function () {
    $component = Flatpickr::make('range')
        ->rangePicker()
        ->format('Y-m-d')
        ->minDate('2024-01-01')
        ->maxDate('2024-12-31');

    $stringRules = collect(validationRulesFor($component))
        ->filter(fn ($rule) => is_string($rule))
        ->values()
        ->all();

    expect($stringRules)->not->toContain('after_or_equal:2024-01-01')
        ->and($stringRules)->not->toContain('before_or_equal:2024-12-31');
});

it('skips multiple picker validation when the value is blank', function () {
    $component = Flatpickr::make('dates')
        ->multiplePicker()
        ->format('Y-m-d')
        ->conjunction(',');

    $closureRule = collect(validationRulesFor($component))
        ->first(fn ($rule) => $rule instanceof Closure);

    $validator = Validator::make(['dates' => ''], ['dates' => [$closureRule]]);

    expect($validator->passes())->toBeTrue();
});

it('skips range picker validation when the value is blank', function () {
    $component = Flatpickr::make('range')
        ->rangePicker()
        ->format('Y-m-d');

    $closureRule = collect(validationRulesFor($component))
        ->first(fn ($rule) => $rule instanceof Closure);

    $validator = Validator::make(['range' => ''], ['range' => [$closureRule]]);

    expect($validator->passes())->toBeTrue();
});

it('accepts valid multiple picker values', function () {
    $component = Flatpickr::make('dates')
        ->multiplePicker()
        ->format('Y-m-d')
        ->conjunction(',');

    $closureRule = collect(validationRulesFor($component))
        ->first(fn ($rule) => $rule instanceof Closure);

    $validator = Validator::make(
        ['dates' => '2024-06-01,2024-06-15'],
        ['dates' => [$closureRule]],
    );

    expect($validator->passes())->toBeTrue();
});

it('accepts valid range picker values', function () {
    $component = Flatpickr::make('range')
        ->rangePicker()
        ->format('Y-m-d');

    $closureRule = collect(validationRulesFor($component))
        ->first(fn ($rule) => $rule instanceof Closure);

    $validator = Validator::make(
        ['range' => '2024-06-01 to 2024-06-15'],
        ['range' => [$closureRule]],
    );

    expect($validator->passes())->toBeTrue();
});

it('validates a time-only picker against its format instead of the date rule', function () {
    $component = Flatpickr::make('start_time')->timePicker()->format('H:i');

    $rules = validationRulesFor($component);

    expect($rules)->not->toContain('date');

    expect(Validator::make(['start_time' => '14:00'], ['start_time' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['start_time' => '14:60'], ['start_time' => $rules])->fails())->toBeTrue();
});

it('validates a time picker with seconds', function () {
    $rules = validationRulesFor(Flatpickr::make('start_time')->timePicker()->seconds());

    expect(Validator::make(['start_time' => '14:05:30'], ['start_time' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['start_time' => '14:05:60'], ['start_time' => $rules])->fails())->toBeTrue();
});

it('validates a twelve-hour time picker', function () {
    $rules = validationRulesFor(Flatpickr::make('start_time')->timePicker()->format('h:i K'));

    expect(Validator::make(['start_time' => '9:30 PM'], ['start_time' => $rules])->passes())->toBeTrue()
        ->and(Validator::make(['start_time' => '9:30'], ['start_time' => $rules])->fails())->toBeTrue();
});
