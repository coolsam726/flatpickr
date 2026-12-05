# RFC 0001: Split range picker across two form fields

| Field | Value |
|-------|-------|
| **Status** | Implemented |
| **Author** | @coolsam726 |
| **Created** | 2026-06-13 |
| **Implemented in** | [#153](https://github.com/coolsam726/flatpickr/pull/153); dual-input UX follow-ups [#172](https://github.com/coolsam726/flatpickr/issues/172)–[#179](https://github.com/coolsam726/flatpickr/issues/179) |

## Summary

Add an optional `rangeEnd()` API so a single range Flatpickr field can read and write two separate model attributes (for example `starts_at` and `ends_at`) instead of storing a joined string or array on one field. The field renders a **grouped Start | End** UI that shares one Flatpickr range calendar.

## Motivation

Today, `->rangePicker()` binds to one state path. Live editing uses a **joined string**; dehydration yields an **array of two date strings** (or use `->asArray()` to keep an array live as well):

```php
Flatpickr::make('booking_period')
    ->rangePicker()
    ->format('Y-m-d');

// Live (default): "2024-06-01 to 2024-06-15"
// Dehydrated: ['2024-06-01', '2024-06-15']
```

That works for JSON columns or virtual attributes, but most Laravel models use **separate columns** for start and end dates. Developers then either:

- store JSON in one column (poor for querying/indexing), or
- manually split/join range state in form callbacks (repetitive and error-prone).

We want one range experience (two grouped inputs, one calendar) while persisting to two first-class attributes with no boilerplate.

## Goals

- Keep single-field range behaviour as the default (joined live string; array on dehydrate; optional `asArray()` for live arrays).
- Allow mapping a range picker to a second sibling state path via a fluent API.
- Hydrate from two DB values when editing; dehydrate back to two values on save.
- Keep the end field updated **live** so validation and reactive fields on `ends_at` work before save.
- Keep `starts_at` / `ends_at` as **start-only** and **end-only** in live Livewire state.
- Dual inputs: Start focus = fresh two-click range; End focus = complete end when start is set (calendar view prefers end date when set).

## Non-goals

- A second schema `Flatpickr` component on `ends_at` (this field owns both visible inputs).
- Automatic creation of a hidden `ends_at` field in the schema (developers own their model/fillable attributes).
- Range-end splitting for `multiplePicker()` (out of scope for this RFC).
- Combining `rangeEnd()` with `asArray()` (split fields already expose two scalars).

## Proposed API

```php
Flatpickr::make('starts_at')
    ->label('Event dates')
    ->rangePicker()
    ->rangeEnd('ends_at')
    ->format('Y-m-d');
```

| Method | Description |
|--------|-------------|
| `rangeEnd(string \| Closure \| null $field)` | Relative state path of the end date field (sibling by default). Supports closures for dynamic paths. |
| `getRangeEndField()` | Resolved end field name. |
| `getRangeEndStatePath()` | Absolute state path used during dehydration. |
| `hasRangeEndField()` | Whether split dehydration is active. |

### Behaviour

#### Livewire state (while editing)

| Path | Value |
|------|-------|
| `starts_at` | Start date only, e.g. `2024-06-01` |
| `ends_at` | End date only, e.g. `2024-06-15` |

The Alpine component entangles both paths and combines them only for the Flatpickr UI. Livewire / `$get()` always see split values. The field renders **two grouped inputs** (Start | End) that open the same shared range calendar. Focus on Start always starts a fresh two-click selection; focus on End keeps the current start (when set) and waits for the end click, or starts fresh if start is empty.

#### Hydration (load record)

When both `starts_at` and `ends_at` are filled, keep them as separate live values (optionally sorting if inverted). The picker combines them client-side.

When `starts_at` already contains the configured `rangeSeparator` (legacy / mid-edit combined data), split it into start-only + end on hydrate.

#### Dehydration (save)

Override `getStateToDehydrate()` to return **two** keys:

```php
[
    'starts_at' => '2024-06-01',
    'ends_at'   => '2024-06-15',
]
```

Uses existing `dehydrateFlatpickr()` parsing (separator, regex, brute-force split).

Blank picker state clears both paths.

#### Date & time ranges

Combine `->time(true)` with a datetime `format()`. Use `displayFormat()` for human-readable input text (Flatpickr format tokens). Split dehydration via `rangeEnd()` works the same way:

```php
Flatpickr::make('starts_at')
    ->rangePicker()
    ->rangeEnd('ends_at')
    ->time(true)
    ->format('Y-m-d H:i')
    ->displayFormat('M j, Y h:i K')
    ->rangeSeparator(' to ');
```

#### Validation

Existing range validation on the primary field still validates the combined / array value. Rules on `ends_at` (e.g. `after:starts_at`) work because the end field is synced live.

## Alternatives considered

### 1. Two separate date fields with linked min/max

```php
Flatpickr::make('starts_at')->maxDate(fn (Get $get) => $get('ends_at')),
Flatpickr::make('ends_at')->minDate(fn (Get $get) => $get('starts_at')),
```

**Rejected:** Two pickers, poor UX for selecting a range, no shared calendar range selection.

### 2. Custom `afterStateUpdated` in every resource

**Rejected:** Repetitive; easy to forget hydration on edit.

### 3. Store JSON array on one column

**Rejected:** Already supported by default range picker; doesn't solve separate-column models.

### 4. `rangePicker(end: 'ends_at')` parameter

**Rejected for now:** Prefer explicit `->rangeEnd()` chain for readability and optional Closure support.

## Drawbacks

- Developers must **not** add a second Flatpickr on `ends_at` (this component already renders the end input).
- Nested paths rely on Filament's relative state path resolution; deeply nested schemas need careful field naming.

## Implementation plan

- [x] Add `$rangeEndField` property and fluent `rangeEnd()` method.
- [x] Override `getStateToDehydrate()` for split dehydration.
- [x] Extend `afterStateHydrated()` to keep start/end split live (and split legacy combined strings).
- [x] Add `afterStateUpdated()` + `syncRangeEndField()` for live end sync.
- [x] Dual-input Blade/CSS/JS: grouped Start | End, shared picker, focus semantics, mid-pick display revert.
- [x] Pest tests in `FlatpickrRangeEndTest.php` / attributes tests.
- [x] README documentation (`rangeEnd`, `asArray`, `allowInput` defaults).
- [x] Close this RFC as **Implemented** (PR linked below).

## Open questions

_None — RFC closed; implemented as described above._
