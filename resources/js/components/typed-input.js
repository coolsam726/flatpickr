function parts(text) {
    return text.toLowerCase().match(/\d+|\p{L}+/gu) ?? []
}

// Whether a date formatted back with the format it was parsed with still says
// what was typed. Flatpickr parses loosely, so «2026-12-23» read as «d-m-Y»
// gives 20 June 2026 instead of failing. Separators («23.12.2026» for «d-m-Y»),
// leading zeros and letter case are ignored.
export function formattedMatchesTyped(typed, formatted) {
    const typedParts = parts(typed)
    const formattedParts = parts(formatted)

    if (typedParts.length !== formattedParts.length) {
        return false
    }

    return typedParts.every((part, index) => {
        const other = formattedParts[index]

        if (/^\d+$/.test(part) && /^\d+$/.test(other)) {
            return Number(part) === Number(other)
        }

        return part === other
    })
}

// Parse typed text with the first format it actually matches, trying the
// displayed format before the stored one. When none matches, keep the
// displayed format's reading, as before.
export function parseTypedDate(fp, text, formats) {
    const candidates = formats.filter(Boolean)

    for (const format of candidates) {
        const parsed = fp.parseDate(text, format)

        if (
            parsed &&
            formattedMatchesTyped(text, fp.formatDate(parsed, format))
        ) {
            return parsed
        }
    }

    return candidates.length ? fp.parseDate(text, candidates[0]) : undefined
}
