import assert from 'node:assert/strict'
import { test } from 'node:test'
import { english } from 'flatpickr/dist/esm/l10n/default'
import { defaults } from 'flatpickr/dist/esm/types/options'
import {
    createDateFormatter,
    createDateParser,
} from 'flatpickr/dist/esm/utils/dates'
import { tokenRegex } from 'flatpickr/dist/esm/utils/formatting'
import {
    formattedMatchesTyped,
    parseTypedDate,
} from '../../resources/js/components/typed-input.js'

// A picker instance builds its parser and formatter the same way, and fills in
// the locale-dependent token patterns when it is created.
tokenRegex.D = `(${english.weekdays.shorthand.join('|')})`
tokenRegex.l = `(${english.weekdays.longhand.join('|')})`
tokenRegex.M = `(${english.months.shorthand.join('|')})`
tokenRegex.F = `(${english.months.longhand.join('|')})`
tokenRegex.K = `(${english.amPM.join('|')}|${english.amPM
    .map((value) => value.toLowerCase())
    .join('|')})`

const config = { ...defaults, errorHandler: () => {} }
const fp = {
    parseDate: createDateParser({ config, l10n: english }),
    formatDate: createDateFormatter({ config, l10n: english }),
}

function typed(text, altFormat, dateFormat) {
    const parsed = parseTypedDate(fp, text, [altFormat, dateFormat])

    return parsed ? fp.formatDate(parsed, dateFormat) : parsed
}

test('reads text in the displayed format', () => {
    assert.equal(typed('23-12-2026', 'd-m-Y', 'Y-m-d'), '2026-12-23')
    assert.equal(typed('23.12.2026', 'd-m-Y', 'Y-m-d'), '2026-12-23')
    assert.equal(typed('1-2-2026', 'd-m-Y', 'Y-m-d'), '2026-02-01')
    assert.equal(
        typed('23/12/2026 14:05', 'd/m/Y H:i', 'Y-m-d H:i'),
        '2026-12-23 14:05',
    )
})

test('falls back to the stored format when the text is written in it', () => {
    assert.equal(typed('2026-12-23', 'd-m-Y', 'Y-m-d'), '2026-12-23')
    assert.equal(
        typed('2026-12-23 14:05', 'd/m/Y H:i', 'Y-m-d H:i'),
        '2026-12-23 14:05',
    )
    assert.equal(typed('14:00', 'h:i K', 'H:i'), '14:00')
})

test('reads twelve-hour times', () => {
    assert.equal(typed('09:30 PM', 'h:i K', 'H:i'), '21:30')
    assert.equal(typed('9:30 am', 'h:i K', 'H:i'), '09:30')
})

test('reads month names', () => {
    assert.equal(typed('March 2026', 'F Y', 'Y-m'), '2026-03')
    assert.equal(typed('2026-03', 'F Y', 'Y-m'), '2026-03')
})

test('keeps the displayed format reading when no format matches', () => {
    assert.deepEqual(
        parseTypedDate(fp, 'hello', ['d-m-Y', 'Y-m-d']),
        fp.parseDate('hello', 'd-m-Y'),
    )
})

test('uses the stored format alone without an alt input', () => {
    assert.equal(
        fp.formatDate(parseTypedDate(fp, '2026-12-23', ['Y-m-d']), 'Y-m-d'),
        '2026-12-23',
    )
})

test('compares typed and formatted text by their parts', () => {
    assert.equal(formattedMatchesTyped('23.12.2026', '23-12-2026'), true)
    assert.equal(formattedMatchesTyped('2026-12-23', '20-06-2026'), false)
    assert.equal(formattedMatchesTyped('14:00', '2:00 PM'), false)
    assert.equal(formattedMatchesTyped('Décembre 2026', 'décembre 2026'), true)
    assert.equal(formattedMatchesTyped('Mar 2026', 'January 2026'), false)
})
