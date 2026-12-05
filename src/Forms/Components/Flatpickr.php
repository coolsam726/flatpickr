<?php

namespace Coolsam\Flatpickr\Forms\Components;

use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;
use Closure;
use Coolsam\Flatpickr\Enums\FlatpickrMode;
use Coolsam\Flatpickr\Enums\FlatpickrMonthSelectorType;
use Coolsam\Flatpickr\Enums\FlatpickrPosition;
use Coolsam\Flatpickr\Enums\FlatpickrTheme;
use Coolsam\Flatpickr\FilamentFlatpickr;
use DateTime;
use DateTimeInterface;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\ComponentAttributeBag;

class Flatpickr extends Field
{
    /**
     * @phpstan-ignore-next-line
     */
    protected string $view = 'flatpickr::forms.components.flatpickr';

    protected bool | Closure $isNative = false;

    // Add all the following as protected properties: https://flatpickr.js.org/options/
    protected string | Closure | null $displayFormat = null;

    protected string | Closure | null $format = null;

    protected string | Closure | null $timezone = null;

    protected bool | Closure $hasTime = false;

    protected bool | Closure $hasDate = true;

    protected bool | Closure $hasSeconds = false;

    protected CarbonInterface | string | Closure | null $minDate = null;

    protected CarbonInterface | string | Closure | null $maxDate = null;

    protected string | array | Closure | null $locale = null;

    protected string | Closure $rangeSeparator = ' to ';

    // Additional Field properties needed by the view
    protected array | Closure | null $datalistOptions = null;

    protected string | Closure | null $placeholder = null;

    protected bool | Closure $isReadOnly = false;

    protected bool | Closure $isAutofocused = false;

    protected array | Closure $extraAlpineAttributes = [];

    protected array | Closure $prefixActions = [];

    protected string | Closure | null $prefixIcon = null;

    protected string | Closure | null $prefixIconColor = null;

    protected string | Closure | null $prefixLabel = null;

    protected array | Closure $suffixActions = [];

    protected string | Closure | null $suffixIcon = null;

    protected string | Closure | null $suffixIconColor = null;

    protected string | Closure | null $suffixLabel = null;

    protected bool | Closure $isPrefixInline = false;

    protected bool | Closure $isSuffixInline = false;

    // Flatpickr specific properties
    protected bool | Closure $altInput = true;

    protected string | Closure $altInputClass = '';

    protected bool | Closure $allowInput = false;

    protected bool | Closure $allowInvalidPreload = false;

    protected string | Closure | null $appendTo = null;

    protected string | Closure | null $ariaDateFormat = null;

    protected string | Closure $conjunction = ',';

    protected bool | Closure $clickOpens = true;

    protected string | Closure | null $dateFormat = null;

    protected string | Closure | array | null $defaultDate = null;

    protected int | Closure $defaultHour = 12;

    protected int | Closure $defaultMinute = 0;

    protected array | Closure | null $disableDates = null;

    protected bool | Closure $disableMobile = false;

    protected array | Closure | null $enableDates = null;

    protected int | Closure $hourIncrement = 1;

    protected bool | Closure $inline = false;

    protected int | Closure $minuteIncrement = 5;

    protected FlatpickrMode | Closure $mode = FlatpickrMode::SINGLE;

    protected bool | Closure $noCalendar = false;

    protected FlatpickrPosition | Closure $position = FlatpickrPosition::AUTO;

    protected string | Closure | null $prevArrow = null;

    protected string | Closure | null $nextArrow = null;

    protected bool | Closure $shorthandCurrentMonth = false;

    protected int | Closure $showMonths = 1;

    protected bool | Closure $time24hr = true;

    protected bool | Closure $weekNumbers = false;

    protected bool | Closure $weekPicker = false;

    protected bool | Closure $monthPicker = false;

    protected bool | Closure $yearPicker = false;

    protected bool | Closure $rangePicker = false;

    protected string | Closure | null $rangeEndField = null;

    /**
     * Keep range/multiple live state as an array of date strings instead of a
     * joined string (e.g. ['2026-01-01', '2026-12-31']). Opt-in; default is the
     * combined string for the picker display binding.
     */
    protected bool | Closure $asArray = false;

    protected bool | Closure $multiplePicker = false;

    protected bool | Closure $timePicker = false;

    protected FlatpickrMonthSelectorType | Closure $monthSelectorType = FlatpickrMonthSelectorType::DROPDOWN_SELECTOR;

    // DateTimePicker methods we need
    public function displayFormat(string | Closure | null $format): static
    {
        $this->displayFormat = $format;

        return $this;
    }

    public function getDisplayFormat(): ?string
    {
        return $this->evaluate($this->displayFormat);
    }

    public function format(string | Closure | null $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getFormat(): string
    {
        $format = $this->evaluate($this->format);

        if ($format !== null) {
            return $format;
        }

        if ($this->isYearPicker()) {
            return 'Y';
        }

        if ($this->isTimePicker() || ($this->hasTime() && ! $this->hasDate())) {
            return $this->hasSeconds() ? 'H:i:S' : 'H:i';
        }

        return $this->hasTime() ? 'Y-m-d H:i:s' : 'Y-m-d';
    }

    /**
     * The format is written in Flatpickr tokens, which the browser uses as is.
     * PHP reads several letters differently (Flatpickr «S» is seconds, PHP «S»
     * the ordinal suffix), so parsing and formatting on the server use this
     * translation instead.
     */
    public function getPhpFormat(): string
    {
        return static::flatpickrFormatToPhp(ltrim($this->getFormat(), '!'));
    }

    public static function flatpickrFormatToPhp(string $format): string
    {
        $tokens = [
            'D' => 'D', 'F' => 'F', 'H' => 'H', 'M' => 'M', 'U' => 'U', 'W' => 'W', 'Y' => 'Y',
            'd' => 'd', 'i' => 'i', 'j' => 'j', 'l' => 'l', 'm' => 'm', 'n' => 'n', 'w' => 'w', 'y' => 'y',
            'G' => 'h', 'h' => 'g', 'S' => 's', 's' => 's', 'K' => 'A', 'J' => 'jS',
            'Z' => 'Y-m-d\TH:i:s.vp',
        ];

        $php = '';
        $length = strlen($format);

        for ($i = 0; $i < $length; $i++) {
            $char = $format[$i];

            if ($char === '\\') {
                $php .= '\\' . ($format[++$i] ?? '\\');

                continue;
            }

            if (isset($tokens[$char])) {
                $php .= $tokens[$char];

                continue;
            }

            // Anything else is a literal for Flatpickr, but may be a token or a
            // modifier («!», «|», «+», …) for PHP.
            $php .= (ctype_alpha($char) || str_contains('!|+?*#', $char)) ? '\\' . $char : $char;
        }

        return $php;
    }

    /**
     * Whether a submitted value matches the field's format exactly: no parse
     * errors and no overflow such as «14:60» or «31/02/2026».
     */
    public function matchesFormat(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $date = DateTime::createFromFormat('!' . $this->getPhpFormat(), $value);
        $errors = DateTime::getLastErrors();

        return $date !== false && (! $errors || ($errors['error_count'] === 0 && $errors['warning_count'] === 0));
    }

    /**
     * Laravel's «date» validation rule.
     */
    protected static function passesDateRule(mixed $value): bool
    {
        if ($value instanceof DateTimeInterface) {
            return true;
        }

        if ((! is_string($value) && ! is_numeric($value)) || strtotime((string) $value) === false) {
            return false;
        }

        $date = date_parse((string) $value);

        return checkdate((int) $date['month'], (int) $date['day'], (int) $date['year']);
    }

    public function timezone(string | Closure | null $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function getTimezone(): string
    {
        return $this->evaluate($this->timezone) ?? config('app.timezone');
    }

    public function time(bool | Closure $condition = true): static
    {
        $this->hasTime = $condition;

        return $this;
    }

    public function hasTime(): bool
    {
        return $this->evaluate($this->hasTime);
    }

    public function date(bool | Closure $condition = true): static
    {
        $this->hasDate = $condition;

        return $this;
    }

    public function hasDate(): bool
    {
        return $this->evaluate($this->hasDate);
    }

    public function seconds(bool | Closure $condition = true): static
    {
        $this->hasSeconds = $condition;

        return $this;
    }

    public function hasSeconds(): bool
    {
        return $this->evaluate($this->hasSeconds);
    }

    public function locale(string | array | Closure | null $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getLocale(): string | array | null
    {
        return $this->evaluate($this->locale);
    }

    public function rangeSeparator(string | Closure $separator): static
    {
        $this->rangeSeparator = $separator;

        return $this;
    }

    public function getRangeSeparator(): string
    {
        return $this->evaluate($this->rangeSeparator);
    }

    public function rangeEnd(string | Closure | null $field): static
    {
        $this->rangeEndField = $field;

        return $this;
    }

    public function getRangeEndField(): ?string
    {
        return $this->evaluate($this->rangeEndField);
    }

    public function hasRangeEndField(): bool
    {
        return filled($this->getRangeEndField());
    }

    public function getRangeEndStatePath(): string
    {
        $endField = (string) $this->getRangeEndField();

        if (isset($this->container)) {
            return $this->resolveRelativeStatePath($endField);
        }

        if (! filled($this->statePath)) {
            return $endField;
        }

        if (str_contains($this->statePath, '.')) {
            return Str::beforeLast($this->statePath, '.') . '.' . $endField;
        }

        return $endField;
    }

    protected function getDehydrationStatePath(): string
    {
        if (isset($this->container)) {
            return $this->getStatePath();
        }

        return $this->statePath ?? '';
    }

    /**
     * @return array<string, mixed>
     */
    public function getStateToDehydrate(mixed $state): array
    {
        if (! ($this->hasRangeEndField() && $this->isRangePicker())) {
            return parent::getStateToDehydrate($state);
        }

        if ($state === '') {
            $state = null;
        }

        foreach ($this->getStateCasts() as $stateCast) {
            $state = $stateCast->get($state);
        }

        $startPath = $this->getDehydrationStatePath();
        $endPath = $this->getRangeEndStatePath();

        if (blank($state)) {
            return [
                $startPath => null,
                $endPath => null,
            ];
        }

        $isCombinedRange = is_array($state)
            ? count($state) >= 2
            : $this->stateContainsRangeSeparator($state);

        // Start-only live state (after Alpine / afterStateUpdated split). Avoid
        // dehydrateFlatpickr()'s brute-force splitter, which can invent a second
        // date from a single Y-m-d string.
        if (! $isCombinedRange) {
            return [
                $startPath => $this->dehydrateSingleRangeSide($state),
                $endPath => $this->dehydrateRangeEndSiblingState(),
            ];
        }

        $dehydrated = static::dehydrateFlatpickr($this, $state);

        if (! is_array($dehydrated)) {
            return [
                $startPath => $dehydrated,
                $endPath => $this->dehydrateRangeEndSiblingState(),
            ];
        }

        [$start, $end] = array_pad($dehydrated, 2, null);

        return [
            $startPath => $start,
            $endPath => $end,
        ];
    }

    protected function dehydrateSingleRangeSide(mixed $state): mixed
    {
        if ($state instanceof CarbonInterface) {
            return $state;
        }

        $parsed = $this->parseToCarbon($state);

        if (! $parsed) {
            return null;
        }

        $parsed = $parsed->setTimezone(config('app.timezone'));

        if (! $this->isNative()) {
            return $parsed->format($this->getPhpFormat());
        }

        if (! $this->hasTime()) {
            return $parsed->toDateString();
        }

        $precision = $this->hasSeconds() ? 'second' : 'minute';

        if (! $this->hasDate()) {
            return $parsed->toTimeString($precision);
        }

        return $parsed->toDateTimeString($precision);
    }

    protected function dehydrateRangeEndSiblingState(): mixed
    {
        if (! isset($this->container)) {
            return null;
        }

        $endState = $this->makeGetUtility()($this->getRangeEndField());

        if (blank($endState)) {
            return null;
        }

        if ($this->stateContainsRangeSeparator($endState)) {
            return $this->resolveRangeEndStateValue($endState);
        }

        return $this->dehydrateSingleRangeSide($endState);
    }

    /**
     * @param  array<int, mixed>  $dates
     * @return array<int, mixed>
     */
    protected static function sortRangeDates(array $dates, Flatpickr $component): array
    {
        if (count($dates) < 2) {
            return $dates;
        }

        $sortable = collect($dates)->map(function (mixed $date) use ($component): ?array {
            $parsed = $component->parseToCarbon($date);

            if (! $parsed) {
                return null;
            }

            return [
                'timestamp' => $parsed->getTimestamp(),
                'value' => $date,
            ];
        })->filter()->values();

        if ($sortable->count() < 2) {
            return $dates;
        }

        return $sortable->sortBy('timestamp')->pluck('value')->all();
    }

    protected function normalizeSortedRangeState(mixed $state): mixed
    {
        if (! $this->isRangePicker() || blank($state)) {
            return $state;
        }

        if (is_array($state)) {
            $sorted = static::sortRangeDates($state, $this);

            return $sorted === $state ? $state : $sorted;
        }

        if (! is_string($state)) {
            return $state;
        }

        $parts = static::splitRangeString($state, $this, allowBruteForce: false);

        if (count($parts) < 2 || blank($parts[1])) {
            return $state;
        }

        $sorted = static::sortRangeDates($parts, $this);

        if ($this->isAsArray() && ! $this->hasRangeEndField()) {
            return $sorted;
        }

        $normalized = implode($this->getRangeSeparator(), $sorted);

        return $normalized === $state ? $state : $normalized;
    }

    protected function resolveRangeEndStateValue(mixed $state): ?string
    {
        if (blank($state)) {
            return null;
        }

        $dates = is_array($state)
            ? $state
            : static::splitRangeString((string) $state, $this, allowBruteForce: false);

        if (count($dates) < 2 || blank($dates[1])) {
            return null;
        }

        $dates = static::sortRangeDates($dates, $this);

        $end = $this->parseToCarbon($dates[1]);

        if (! $end) {
            return null;
        }

        return $end->format($this->getPhpFormat());
    }

    protected function resolveRangeStartStateValue(mixed $state): ?string
    {
        if (blank($state)) {
            return null;
        }

        $dates = is_array($state)
            ? $state
            : static::splitRangeString((string) $state, $this, allowBruteForce: false);

        if (count($dates) < 1 || blank($dates[0])) {
            return null;
        }

        $dates = static::sortRangeDates($dates, $this);

        $start = $this->parseToCarbon($dates[0]);

        if (! $start) {
            return null;
        }

        return $start->format($this->getPhpFormat());
    }

    protected function stateContainsRangeSeparator(mixed $state): bool
    {
        return is_string($state)
            && filled($this->getRangeSeparator())
            && str($state)->contains($this->getRangeSeparator());
    }

    protected function syncRangeEndField(mixed $state, Set $set): void
    {
        if (blank($state)) {
            $set($this->getRangeEndField(), null);

            return;
        }

        // Combined picker strings still arrive from tests / legacy clients —
        // split them into start-only + end-only live state. When Alpine already
        // wrote start/end separately, leave the sibling end value alone.
        if (! ($this->stateContainsRangeSeparator($state) || is_array($state))) {
            return;
        }

        $endValue = $this->resolveRangeEndStateValue($state);
        $startValue = $this->resolveRangeStartStateValue($state);

        if ($endValue === null || $startValue === null) {
            return;
        }

        $set($this->getRangeEndField(), $endValue);
        $this->state($startValue);
    }

    // Methods needed by the view
    public function datalist(array | Closure | null $options): static
    {
        $this->datalistOptions = $options;

        return $this;
    }

    public function getDatalistOptions(): ?array
    {
        return $this->evaluate($this->datalistOptions);
    }

    public function getStep(): ?string
    {
        return null;
    }

    public function getType(): string
    {
        if ($this->hasTime() && $this->hasDate()) {
            return 'datetime-local';
        }

        if ($this->hasTime()) {
            return 'time';
        }

        return 'date';
    }

    public function isNative(): bool
    {
        return $this->evaluate($this->isNative);
    }

    public function placeholder(string | Closure | null $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function getPlaceholder(): ?string
    {
        return $this->evaluate($this->placeholder);
    }

    public function readOnly(bool | Closure $condition = true): static
    {
        $this->isReadOnly = $condition;

        return $this;
    }

    public function isReadOnly(): bool
    {
        return $this->evaluate($this->isReadOnly);
    }

    public function autofocus(bool | Closure $condition = true): static
    {
        $this->isAutofocused = $condition;

        return $this;
    }

    public function isAutofocused(): bool
    {
        return $this->evaluate($this->isAutofocused);
    }

    public function extraAlpineAttributes(array | Closure $attributes): static
    {
        $this->extraAlpineAttributes = $attributes;

        return $this;
    }

    public function getExtraAlpineAttributes(): array
    {
        return $this->evaluate($this->extraAlpineAttributes);
    }

    public function getExtraInputAttributeBag(): ComponentAttributeBag
    {
        return new ComponentAttributeBag($this->getExtraAttributes());
    }

    // Prefix methods
    public function prefixActions(array | Closure $actions): static
    {
        $this->prefixActions = $actions;

        return $this;
    }

    public function getPrefixActions(): array
    {
        return $this->evaluate($this->prefixActions);
    }

    public function prefixIcon(string | Closure | null $icon): static
    {
        $this->prefixIcon = $icon;

        return $this;
    }

    public function getPrefixIcon(): ?string
    {
        return $this->evaluate($this->prefixIcon);
    }

    public function prefixIconColor(string | Closure | null $color): static
    {
        $this->prefixIconColor = $color;

        return $this;
    }

    public function getPrefixIconColor(): ?string
    {
        return $this->evaluate($this->prefixIconColor);
    }

    public function prefixLabel(string | Closure | null $label): static
    {
        $this->prefixLabel = $label;

        return $this;
    }

    public function getPrefixLabel(): ?string
    {
        return $this->evaluate($this->prefixLabel);
    }

    public function isPrefixInline(): bool
    {
        return $this->evaluate($this->isPrefixInline);
    }

    // Suffix methods
    public function suffixActions(array | Closure $actions): static
    {
        $this->suffixActions = $actions;

        return $this;
    }

    public function getSuffixActions(): array
    {
        return $this->evaluate($this->suffixActions);
    }

    public function suffixIcon(string | Closure | null $icon): static
    {
        $this->suffixIcon = $icon;

        return $this;
    }

    public function getSuffixIcon(): ?string
    {
        return $this->evaluate($this->suffixIcon);
    }

    public function suffixIconColor(string | Closure | null $color): static
    {
        $this->suffixIconColor = $color;

        return $this;
    }

    public function getSuffixIconColor(): ?string
    {
        return $this->evaluate($this->suffixIconColor);
    }

    public function suffixLabel(string | Closure | null $label): static
    {
        $this->suffixLabel = $label;

        return $this;
    }

    public function getSuffixLabel(): ?string
    {
        return $this->evaluate($this->suffixLabel);
    }

    public function isSuffixInline(): bool
    {
        return $this->evaluate($this->isSuffixInline);
    }

    /**
     * The timezone the field shows its value in. A date without a time is a
     * calendar day, not an instant, so it is never converted.
     */
    public function getStateTimezone(): string
    {
        return $this->hasTime() ? $this->getTimezone() : config('app.timezone');
    }

    /**
     * Parse a value as the field shows it, in the field's timezone.
     */
    protected function parseToCarbon($state): ?CarbonInterface
    {
        if ($state instanceof CarbonInterface) {
            return $state->copy()->setTimezone($this->getStateTimezone());
        }

        return $this->parseInTimezone($state, $this->getStateTimezone());
    }

    /**
     * Parse a value as it is stored, in the app timezone, and convert it to
     * the timezone the field shows it in.
     */
    protected function parseStoredState($state): ?CarbonInterface
    {
        if ($state instanceof CarbonInterface) {
            return $state->copy()->setTimezone($this->getStateTimezone());
        }

        return $this->parseInTimezone($state, config('app.timezone'))?->setTimezone($this->getStateTimezone());
    }

    protected function parseInTimezone(mixed $state, string $timezone): ?CarbonInterface
    {
        try {
            if ($this->isTimePicker() || ($this->hasTime() && ! $this->hasDate())) {
                // Time-only values keep today's date: «!» would put them on
                // 1970-01-01, whose UTC offsets differ from today's in many zones.
                return Carbon::createFromFormat($this->getPhpFormat(), (string) $state, $timezone);
            }

            // «!» resets every field the format does not mention, so a
            // date-only «Y-m-d» lands on midnight instead of the current clock
            // time and is the same value on every save.
            return Carbon::createFromFormat('!' . $this->getPhpFormat(), (string) $state, $timezone);
        } catch (InvalidFormatException $exception) {
            try {
                return Carbon::parse($state, $timezone);
            } catch (InvalidFormatException $exception) {
                return null;
            }
        }
    }

    public function hydrateFlatpickr(Flatpickr $component, $state): void
    {
        if (blank($state)) {
            return;
        }

        if ($component->isMultiplePicker()) {
            $conjunction = $this->getConjunction();
            if (is_array($state)) {
                $state = collect($state)->map(static fn ($date) => $component->parseStoredState($date));
            } else {
                $state = collect([$state])->map(static fn ($date) => $component->parseStoredState($date));
            }
            $state = $state->filter(static fn ($date) => $date instanceof CarbonInterface);
        } elseif ($component->isRangePicker()) {
            $conjunction = $component->getRangeSeparator();
            if (is_array($state)) {
                $parts = $state;
            } else {
                $parts = static::splitRangeString((string) $state, $component, allowBruteForce: false);
                if (count($parts) < 2) {
                    $parts = [$state];
                }
            }
            $state = collect($parts)
                ->map(static fn ($date) => $component->parseStoredState($date))
                ->filter(static fn ($date) => $date instanceof CarbonInterface)
                ->take(2);
        } else {
            $conjunction = null;
            $state = $component->parseStoredState($state);
        }

        if ($state instanceof CarbonInterface) {
            if (! $component->isNative()) {
                $component->state($state->format($component->getPhpFormat()));

                return;
            }

            if (! $component->hasTime()) {
                $component->state($state->toDateString());

                return;
            }

            $precision = $component->hasSeconds() ? 'second' : 'minute';

            if (! $component->hasDate()) {
                $component->state($state->toTimeString($precision));

                return;
            }

            $component->state($state->toDateTimeString($precision));
        } elseif ($state instanceof Collection) {
            $formatted = $state->map(function ($date) use ($component) {
                if (! $component->isNative()) {
                    return $date->format($component->getPhpFormat());
                }
                if (! $component->hasTime()) {
                    return $date->toDateString();
                }
                $precision = $component->hasSeconds() ? 'second' : 'minute';
                if (! $component->hasDate()) {
                    return $date->toTimeString($precision);
                }

                return $date->toDateTimeString($precision);
            })->values();

            if (
                $component->isAsArray()
                && ! $component->hasRangeEndField()
                && ($component->isRangePicker() || $component->isMultiplePicker())
            ) {
                $component->state($formatted->all());

                return;
            }

            $component->state($formatted->implode($conjunction));

            return;
        } else {
            $component->state(null);

            return;
        }
    }

    public static function dehydrateFlatpickr(Flatpickr $component, $state): array | CarbonInterface | string | null
    {
        if (blank($state)) {
            return null;
        }

        // try to convert the state to a Carbon instance
        if (! ($component->isMultiplePicker() || $component->isRangePicker())) {
            try {
                $res = $component->parseToCarbon($state);
                if ($res) {
                    $state = $res->setTimezone(config('app.timezone'));
                }
            } catch (InvalidFormatException $exception) {
                return $state;
            }
        }

        if (! $state instanceof CarbonInterface) {
            if (is_array($state)) {
                $range = $state;
            } elseif (is_string($state)) {
                if ($component->isRangePicker()) {
                    $range = self::splitRangeString($state, $component);
                } elseif ($component->isMultiplePicker()) {
                    $range = str($state)->explode($component->getConjunction());
                } else {
                    $range = [$state];
                }
            } else {
                return null;
            }

            return collect($range)->map(function ($date) use ($component) {
                $parsed = $component->parseToCarbon($date);

                if (! $parsed) {
                    return null;
                }

                $parsed = $parsed->setTimezone(config('app.timezone'));

                if (! $component->isNative()) {
                    return $parsed->format($component->getPhpFormat());
                }

                if (! $component->hasTime()) {
                    return $parsed->toDateString();
                }

                $precision = $component->hasSeconds() ? 'second' : 'minute';

                if (! $component->hasDate()) {
                    return $parsed->toTimeString($precision);
                }

                return $parsed->toDateTimeString();
            })->filter()->values()->when(
                $component->isRangePicker(),
                fn (Collection $dates) => $dates->count() >= 2
                    ? collect(static::sortRangeDates($dates->all(), $component))
                    : $dates,
            )->toArray();
        }

        if ($component->isTimePicker() || ($component->hasTime() && ! $component->hasDate())) {
            $precision = $component->hasSeconds() ? 'second' : 'minute';

            return $state->toTimeString($precision);
        }

        return $state;
    }

    protected static function splitRangeString(string $state, Flatpickr $component, bool $allowBruteForce = true): array
    {
        $state = trim($state);

        $separator = $component->getRangeSeparator();

        if (filled($separator) && str($state)->contains($separator)) {
            $parts = str($state)->explode($separator)->map(fn (string $part) => trim($part))->filter()->values()->all();

            if (count($parts) >= 2) {
                return [$parts[0], $parts[1]];
            }
        }

        $matches = self::extractDateMatches($state, $component);
        if (count($matches) >= 2) {
            return [$matches[0], $matches[1]];
        }

        if (! $allowBruteForce) {
            return [$state];
        }

        $len = strlen($state);
        for ($i = 1; $i < $len; $i++) {
            $firstPart = trim(substr($state, 0, $i));
            $secondPart = trim(substr($state, $i));

            if ($component->parseToCarbon($firstPart) && $component->parseToCarbon($secondPart)) {
                return [$firstPart, $secondPart];
            }
        }

        return [$state];
    }

    protected static function extractDateMatches(string $state, Flatpickr $component): array
    {
        $pattern = self::formatToRegexPattern($component->getFormat());

        if (preg_match_all($pattern, $state, $matches)) {
            return $matches[0];
        }

        return [];
    }

    protected static function formatToRegexPattern(string $format): string
    {
        $regex = '';

        for ($i = 0; $i < strlen($format); $i++) {
            $regex .= match ($format[$i]) {
                'Y' => '\\d{4}',
                'y' => '\\d{2}',
                'm', 'n' => '\\d{1,2}',
                'd', 'j' => '\\d{1,2}',
                'H' => '\\d{1,2}',
                'h', 'g', 'G' => '\\d{1,2}',
                'i' => '\\d{2}',
                's', 'S' => '\\d{2}',
                'K' => '(?:AM|PM|am|pm)',
                default => preg_quote($format[$i], '/'),
            };
        }

        return '/' . $regex . '/';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(function (Flatpickr $component, $state, Get $get, Set $set): void {
            if ($component->hasRangeEndField() && $component->isRangePicker()) {
                $endState = $get($component->getRangeEndField());

                // Legacy / mid-edit combined string on the start path → split live.
                if ($component->stateContainsRangeSeparator($state)) {
                    $normalized = $component->normalizeSortedRangeState($state);
                    $startValue = $component->resolveRangeStartStateValue($normalized);
                    $endValue = $component->resolveRangeEndStateValue($normalized);

                    if (filled($startValue)) {
                        $component->state($startValue);
                    }

                    if (filled($endValue)) {
                        $set($component->getRangeEndField(), $endValue);
                    }

                    return;
                }

                if (filled($state) && filled($endState)) {
                    $sorted = static::sortRangeDates([$state, $endState], $component);
                    $startValue = $component->resolveRangeStartStateValue($sorted);
                    $endValue = $component->resolveRangeEndStateValue($sorted);

                    if (filled($startValue)) {
                        $component->state($startValue);
                    }

                    if (filled($endValue) && $endValue !== $endState) {
                        $set($component->getRangeEndField(), $endValue);
                    }

                    return;
                }
            }

            $component->hydrateFlatpickr($component, $state);
        });

        $this->afterStateUpdated(function (Flatpickr $component, $state, Set $set): void {
            if ($component->isRangePicker()) {
                $normalized = $component->normalizeSortedRangeState($state);

                if ($normalized !== $state && filled($normalized)) {
                    $component->state($normalized);
                    $state = $normalized;
                }

                if ($component->hasRangeEndField()) {
                    $component->syncRangeEndField($state, $set);
                }
            }
        });

        $this->dehydrateStateUsing(fn (Flatpickr $component, $state) => $component::dehydrateFlatpickr(
            $component,
            $state
        ));

        // Laravel's «date» rule refuses a bare time («14:00») and reads
        // «23/12/2026» as month 23, so a value in the field's own format is
        // always accepted; anything the «date» rule accepts still passes.
        // Time-only pickers must match their format exactly. Closures rather
        // than «date_format:» strings, which split formats such as «F j, Y».
        $this->rule(static function (Flatpickr $component): ?Closure {
            if ($component->isRangePicker() || $component->isMultiplePicker()) {
                return null;
            }

            if ($component->isTimePicker()) {
                return static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                    if (blank($value) || $component->matchesFormat($value)) {
                        return;
                    }

                    $fail(__('validation.date_format', ['attribute' => $attribute, 'format' => $component->getFormat()]));
                };
            }

            if (! $component->hasDate()) {
                return null;
            }

            return static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                if (blank($value) || $component->matchesFormat($value) || static::passesDateRule($value)) {
                    return;
                }

                $fail(__('validation.date', ['attribute' => $attribute]));
            };
        });

        $this->rule(static function (Flatpickr $component): ?Closure {
            if ($component->isMultiplePicker() && $component->hasDate()) {
                return static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                    if (blank($value)) {
                        return;
                    }

                    $dates = is_array($value)
                        ? $value
                        : str($value)->explode($component->getConjunction())->filter()->all();

                    foreach ($dates as $date) {
                        if (! $component->parseToCarbon(is_string($date) ? trim($date) : $date)) {
                            $fail(__('validation.date', ['attribute' => $attribute]));
                        }
                    }
                };
            }

            if ($component->isRangePicker() && $component->hasDate()) {
                return static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                    if (blank($value)) {
                        return;
                    }

                    $dates = is_array($value)
                        ? $value
                        : self::splitRangeString((string) $value, $component);

                    foreach ($dates as $date) {
                        if (! $component->parseToCarbon(is_string($date) ? trim($date) : $date)) {
                            $fail(__('validation.date', ['attribute' => $attribute]));
                        }
                    }
                };
            }

            return null;
        });
    }

    // Configuration methods
    public function altFormat(Closure | string | null $altFormat): Flatpickr
    {
        $this->displayFormat($altFormat);

        return $this;
    }

    public function altInput(Closure | bool $altInput = true): Flatpickr
    {
        $this->altInput = $altInput;

        return $this;
    }

    public function altInputClass(Closure | string $altInputClass): Flatpickr
    {
        $this->altInputClass = $altInputClass;

        return $this;
    }

    public function allowInput(Closure | bool $allowInput = true): Flatpickr
    {
        $this->allowInput = $allowInput;

        return $this;
    }

    public function allowInvalidPreload(Closure | bool $allowInvalidPreload = true): Flatpickr
    {
        $this->allowInvalidPreload = $allowInvalidPreload;

        return $this;
    }

    public function appendTo(Closure | string | null $appendTo = null): Flatpickr
    {
        $this->appendTo = $appendTo;

        return $this;
    }

    public function ariaDateFormat(Closure | string | null $ariaDateFormat): Flatpickr
    {
        $this->ariaDateFormat = $ariaDateFormat;

        return $this;
    }

    public function conjunction(Closure | string $conjunction = ','): Flatpickr
    {
        $this->conjunction = $conjunction;

        return $this;
    }

    public function clickOpens(Closure | bool $clickOpens = true): Flatpickr
    {
        $this->clickOpens = $clickOpens;

        return $this;
    }

    public function maxDate(CarbonInterface | string | Closure | null $date): static
    {
        $this->maxDate = $date;

        if (! $this->isMultiplePicker() && ! $this->isRangePicker()) {
            $this->rule(static function (Flatpickr $component) {
                return "before_or_equal:{$component->getMaxDate()}";
            }, static fn (Flatpickr $component): bool => (bool) $component->getMaxDate());
        }

        return $this;
    }

    public function minDate(CarbonInterface | string | Closure | null $date): static
    {
        $this->minDate = $date;

        if (! $this->isMultiplePicker() && ! $this->isRangePicker()) {
            $this->rule(static function (Flatpickr $component) {
                return "after_or_equal:{$component->getMinDate()}";
            }, static fn (Flatpickr $component): bool => (bool) $component->getMinDate());
        }

        return $this;
    }

    public function getMinDate(): ?string
    {
        $date = $this->evaluate($this->minDate);
        if ($date instanceof CarbonInterface) {
            return $date->format('Y-m-d');
        }

        return $date;
    }

    public function getMaxDate(): ?string
    {
        $date = $this->evaluate($this->maxDate);
        if ($date instanceof CarbonInterface) {
            return $date->format('Y-m-d');
        }

        return $date;
    }

    public function dateFormat(Closure | string | null $dateFormat): Flatpickr
    {
        $this->format($dateFormat);

        return $this;
    }

    public function defaultDate(Closure | string | array | null $defaultDate): Flatpickr
    {
        $this->defaultDate = $defaultDate;

        return $this;
    }

    public function defaultHour(Closure | int $defaultHour): Flatpickr
    {
        $this->defaultHour = $defaultHour;

        return $this;
    }

    public function defaultMinute(Closure | int $defaultMinute): Flatpickr
    {
        $this->defaultMinute = $defaultMinute;

        return $this;
    }

    public function disableDates(Closure | array | null $disableDates = null): Flatpickr
    {
        $this->disableDates = $disableDates;

        return $this;
    }

    public function disableMobile(Closure | bool $disableMobile = true): Flatpickr
    {
        $this->disableMobile = $disableMobile;

        return $this;
    }

    public function enableDates(Closure | array | null $enableDates): Flatpickr
    {
        $this->enableDates = $enableDates;

        return $this;
    }

    public function enableTime(Closure | bool $enableTime = true): Flatpickr
    {
        $this->time($enableTime);

        return $this;
    }

    public function enableSeconds(Closure | bool $enableSeconds = true): Flatpickr
    {
        $this->seconds($enableSeconds);

        return $this;
    }

    public function hourIncrement(Closure | int $hourIncrement): Flatpickr
    {
        $this->hourIncrement = $hourIncrement;

        return $this;
    }

    public function minuteIncrement(Closure | int $minuteIncrement): Flatpickr
    {
        $this->minuteIncrement = $minuteIncrement;

        return $this;
    }

    public function mode(Closure | FlatpickrMode $mode): Flatpickr
    {
        $this->mode = $mode;

        return $this;
    }

    public function noCalendar(Closure | bool $noCalendar = true): Flatpickr
    {
        $this->noCalendar = $noCalendar;

        return $this;
    }

    public function position(Closure | FlatpickrPosition $position): Flatpickr
    {
        $this->position = $position;

        return $this;
    }

    public function prevArrow(Closure | string | null $prevArrow): Flatpickr
    {
        $this->prevArrow = $prevArrow;

        return $this;
    }

    public function nextArrow(Closure | string | null $nextArrow): Flatpickr
    {
        $this->nextArrow = $nextArrow;

        return $this;
    }

    public function shorthandCurrentMonth(Closure | bool $shorthandCurrentMonth = true): Flatpickr
    {
        $this->shorthandCurrentMonth = $shorthandCurrentMonth;

        return $this;
    }

    public function showMonths(Closure | int $showMonths = 2): Flatpickr
    {
        $this->showMonths = $showMonths;

        return $this;
    }

    public function time24hr(Closure | bool $time24hr = true): Flatpickr
    {
        $this->time24hr = $time24hr;

        return $this;
    }

    public function weekNumbers(Closure | bool $weekNumbers = true): Flatpickr
    {
        $this->weekNumbers = $weekNumbers;

        return $this;
    }

    public function monthSelectorType(Closure | FlatpickrMonthSelectorType $monthSelectorType): Flatpickr
    {
        $this->monthSelectorType = $monthSelectorType;

        return $this;
    }

    public function weekPicker(Closure | bool $weekPicker = true): Flatpickr
    {
        $this->weekPicker = $weekPicker;

        return $this;
    }

    public function monthPicker(Closure | bool $monthPicker = true): Flatpickr
    {
        $this->monthPicker = $monthPicker;

        return $this;
    }

    public function yearPicker(Closure | bool $yearPicker = true): Flatpickr
    {
        $this->yearPicker = $yearPicker;

        return $this;
    }

    public function rangePicker(Closure | bool $rangePicker = true): Flatpickr
    {
        $this->rangePicker = $rangePicker;

        return $this;
    }

    /**
     * Opt in to live (and hydrated) state as an array of date strings for
     * range/multiple pickers, e.g. ['2026-01-01', '2026-12-31'] instead of
     * "2026-01-01 to 2026-12-31". Does not apply when using rangeEnd().
     */
    public function asArray(bool | Closure $condition = true): static
    {
        $this->asArray = $condition;

        return $this;
    }

    public function isAsArray(): bool
    {
        return (bool) $this->evaluate($this->asArray);
    }

    public function multiplePicker(Closure | bool $multiplePicker = true): Flatpickr
    {
        $this->multiplePicker = $multiplePicker;

        return $this;
    }

    public function timePicker(Closure | bool $timePicker = true): Flatpickr
    {
        $this->timePicker = $timePicker;
        $this->time($timePicker);
        $this->noCalendar($timePicker);

        return $this;
    }

    public function inline(Closure | bool $inline = true): Flatpickr
    {
        $this->inline = $inline;

        return $this;
    }

    // Getters
    public function getThemeAsset(): string
    {
        return FlatpickrTheme::fromConfig()->getAsset();
    }

    public function getLightThemeAsset(): string
    {
        return FlatpickrTheme::LIGHT->getAsset();
    }

    public function getDarkThemeAsset(): string
    {
        return FlatpickrTheme::DARK->getAsset();
    }

    public function getAltFormat(): ?string
    {
        return $this->getDisplayFormat();
    }

    public function getAltInput(): bool
    {
        return $this->evaluate($this->altInput);
    }

    public function getAltInputClass(): string
    {
        return $this->evaluate($this->altInputClass);
    }

    public function getAllowInput(): bool
    {
        return $this->evaluate($this->allowInput);
    }

    public function getAllowInvalidPreload(): bool
    {
        return $this->evaluate($this->allowInvalidPreload);
    }

    public function getAppendTo(): ?string
    {
        return $this->evaluate($this->appendTo);
    }

    public function getAriaDateFormat(): ?string
    {
        return $this->evaluate($this->ariaDateFormat);
    }

    public function getConjunction(): string
    {
        return $this->evaluate($this->conjunction) ?? ',';
    }

    public function getClickOpens(): bool
    {
        return $this->evaluate($this->clickOpens);
    }

    public function getDateFormat(): ?string
    {
        return $this->evaluate($this->dateFormat);
    }

    public function getDefaultDate(): string | array | null
    {
        return $this->evaluate($this->defaultDate);
    }

    public function getDefaultHour(): int
    {
        return $this->evaluate($this->defaultHour);
    }

    public function getDefaultMinute(): int
    {
        return $this->evaluate($this->defaultMinute);
    }

    public function getDisableDates(): ?array
    {
        return $this->evaluate($this->disableDates);
    }

    public function getDisableMobile(): bool
    {
        return $this->evaluate($this->disableMobile);
    }

    public function getEnableDates(): ?array
    {
        return $this->evaluate($this->enableDates);
    }

    public function getEnableTime(): bool
    {
        return $this->hasTime();
    }

    public function getEnableSeconds(): bool
    {
        return $this->hasSeconds();
    }

    public function getHourIncrement(): int
    {
        return $this->evaluate($this->hourIncrement);
    }

    public function getMinuteIncrement(): int
    {
        return $this->evaluate($this->minuteIncrement);
    }

    public function getMode(): FlatpickrMode
    {
        return $this->evaluate($this->mode);
    }

    public function hasNoCalendar(): bool
    {
        return $this->evaluate($this->noCalendar);
    }

    public function getPosition(): FlatpickrPosition
    {
        return $this->evaluate($this->position);
    }

    public function getPrevArrow(): ?string
    {
        return $this->evaluate($this->prevArrow);
    }

    public function getNextArrow(): ?string
    {
        return $this->evaluate($this->nextArrow);
    }

    public function getShorthandCurrentMonth(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->shorthandCurrentMonth));
    }

    public function getShowMonths(): int
    {
        return FilamentFlatpickr::getInt($this->evaluate($this->showMonths));
    }

    public function getTime24hr(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->time24hr));
    }

    public function getWeekNumbers(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->weekNumbers));
    }

    public function getMonthSelectorType(): FlatpickrMonthSelectorType
    {
        return $this->evaluate($this->monthSelectorType);
    }

    public function isTimePicker(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->timePicker)) || ($this->hasNoCalendar() && $this->hasTime());
    }

    public function isWeekPicker(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->weekPicker));
    }

    public function isMonthPicker(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->monthPicker));
    }

    public function isYearPicker(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->yearPicker));
    }

    public function isRangePicker(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->rangePicker) || $this->getMode()->value === FlatpickrMode::RANGE->value);
    }

    public function isMultiplePicker(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->multiplePicker) || $this->getMode()->value === FlatpickrMode::MULTIPLE->value);
    }

    public function isInline(): bool
    {
        return FilamentFlatpickr::getBool($this->evaluate($this->inline));
    }

    public function getFlatpickrAttributes(): array
    {
        $attrs = collect();

        if (filled($this->getDisplayFormat())) {
            $attrs->put('altFormat', $this->getDisplayFormat());
        }
        if (filled($this->getAltInput())) {
            $attrs->put('altInput', FilamentFlatpickr::getBool($this->getAltInput()));
        }
        if (filled($this->getAltInputClass())) {
            $attrs->put('altInputClass', $this->getAltInputClass());
        }
        // Always emit so the picker stays readonly unless allowInput() is opted in
        $attrs->put('allowInput', FilamentFlatpickr::getBool($this->getAllowInput()));
        if (filled($this->getAllowInvalidPreload())) {
            $attrs->put('allowInvalidPreload', FilamentFlatpickr::getBool($this->getAllowInvalidPreload()));
        }
        if (filled($this->getAppendTo())) {
            $attrs->put('appendTo', $this->getAppendTo());
        }
        if (filled($this->getAriaDateFormat())) {
            $attrs->put('ariaDateFormat', $this->getAriaDateFormat());
        }
        if (filled($this->getConjunction())) {
            $attrs->put('conjunction', $this->getConjunction());
        }
        if (filled($this->getRangeSeparator())) {
            $attrs->put('rangeSeparator', $this->getRangeSeparator());
        }
        if (filled($this->getClickOpens())) {
            $attrs->put('clickOpens', FilamentFlatpickr::getBool($this->getClickOpens()));
        }
        if (filled($this->getFormat())) {
            $attrs->put('dateFormat', $this->getFormat());
        }
        if (filled($this->getDefaultDate())) {
            $attrs->put('defaultDate', $this->getDefaultDate());
        }
        if (filled($this->getDefaultHour())) {
            $attrs->put('defaultHour', FilamentFlatpickr::getInt($this->getDefaultHour()));
        }
        if (filled($this->getDefaultMinute())) {
            $attrs->put('defaultMinute', FilamentFlatpickr::getInt($this->getDefaultMinute()));
        }
        if (filled($this->getDisableDates())) {
            $attrs->put('disable', $this->getDisableDates());
        }
        if (filled($this->getDisableMobile())) {
            $attrs->put('disableMobile', FilamentFlatpickr::getBool($this->getDisableMobile()));
        }
        if (filled($this->getEnableDates())) {
            $attrs->put('enable', $this->getEnableDates());
        }
        if (filled($this->hasTime())) {
            $attrs->put('enableTime', FilamentFlatpickr::getBool($this->hasTime()));
        }
        if (filled($this->hasSeconds())) {
            $attrs->put('enableSeconds', FilamentFlatpickr::getBool($this->hasSeconds()));
        }
        if (filled($this->getHourIncrement())) {
            $attrs->put('hourIncrement', FilamentFlatpickr::getInt($this->getHourIncrement()));
        }
        if (filled($this->getMinuteIncrement())) {
            $attrs->put('minuteIncrement', FilamentFlatpickr::getInt($this->getMinuteIncrement()));
        }
        if (filled($this->getMode())) {
            $attrs->put('mode', $this->getMode()->value);
        }
        if (filled($this->isRangePicker())) {
            $attrs->put('rangePicker', ($isRange = FilamentFlatpickr::getBool($this->isRangePicker())));
            if ($isRange) {
                $attrs->put('mode', FlatpickrMode::RANGE->value);
            }
        }
        if ($this->hasRangeEndField()) {
            $attrs->put('rangeEnd', true);
        }
        if ($this->isAsArray() && ! $this->hasRangeEndField()) {
            $attrs->put('asArray', true);
        }
        if (filled($this->isMultiplePicker())) {
            $attrs->put('multiplePicker', ($isMultiple = FilamentFlatpickr::getBool($this->isMultiplePicker())));
            if ($isMultiple) {
                $attrs->put('mode', FlatpickrMode::MULTIPLE->value);
            }
        }
        if (filled($this->hasNoCalendar())) {
            $attrs->put('noCalendar', FilamentFlatpickr::getBool($this->hasNoCalendar()));
        }
        if (filled($this->getPosition())) {
            $attrs->put('position', $this->getPosition()->value);
        }
        if (filled($this->getPrevArrow())) {
            $attrs->put('prevArrow', $this->getPrevArrow());
        }
        if (filled($this->getNextArrow())) {
            $attrs->put('nextArrow', $this->getNextArrow());
        }
        if (filled($this->getShorthandCurrentMonth())) {
            $attrs->put('shorthandCurrentMonth', FilamentFlatpickr::getBool($this->getShorthandCurrentMonth()));
        }
        if (filled($this->getShowMonths())) {
            $attrs->put('showMonths', FilamentFlatpickr::getInt($this->getShowMonths()));
        }
        if (filled($this->getTime24hr())) {
            $attrs->put('time_24hr', FilamentFlatpickr::getBool($this->getTime24hr()));
        }
        if (filled($this->getWeekNumbers())) {
            $attrs->put('weekNumbers', FilamentFlatpickr::getBool($this->getWeekNumbers()));
        }
        if (filled($this->getMonthSelectorType())) {
            $attrs->put('monthSelectorType', $this->getMonthSelectorType()->value);
        }
        if (filled($this->isWeekPicker())) {
            $attrs->put('weekPicker', FilamentFlatpickr::getBool($this->isWeekPicker()));
        }
        if (filled($this->isMonthPicker())) {
            $attrs->put('monthPicker', FilamentFlatpickr::getBool($this->isMonthPicker()));
        }
        if (filled($this->isYearPicker())) {
            $isYearPicker = FilamentFlatpickr::getBool($this->isYearPicker());
            $attrs->put('yearPicker', $isYearPicker);

            if ($isYearPicker) {
                $attrs->put('dateFormat', 'Y');
                $attrs->put('altFormat', $this->getDisplayFormat() ?? 'Y');
            }
        }
        if (filled($this->getLocale())) {
            $attrs->put('locale', $this->getLocale());
        }
        if (filled($this->isTimePicker())) {
            $isTimePicker = FilamentFlatpickr::getBool($this->isTimePicker());
            if ($isTimePicker) {
                $attrs->put('timePicker', true);
                $attrs->put('noCalendar', true);
                $attrs->put('enableTime', true);
            }
            if ($isTimePicker && (! $this->getFormat() || str($this->getFormat())->contains(['Y', 'm', 'd']))) {
                $attrs->put('dateFormat', $this->hasSeconds() ? 'H:i:S' : 'H:i');
                $attrs->put('altFormat', $this->hasSeconds() ? 'h:i:S K' : 'h:i K');
            }
        }
        if (filled($this->getMinDate())) {
            $attrs->put('minDate', $this->getMinDate());
        }
        if (filled($this->getMaxDate())) {
            $attrs->put('maxDate', $this->getMaxDate());
        }
        if (filled($this->isInline())) {
            $attrs->put('inline', $this->isInline());
        }

        return $attrs->toArray();
    }
}
