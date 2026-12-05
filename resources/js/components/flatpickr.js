import dayjs from 'dayjs/esm'
import advancedFormat from 'dayjs/plugin/advancedFormat'
import customParseFormat from 'dayjs/plugin/customParseFormat'
import localeData from 'dayjs/plugin/localeData'
import timezone from 'dayjs/plugin/timezone'
import utc from 'dayjs/plugin/utc'
import flatpickr from 'flatpickr'
import flatpickrLocalesImport from 'flatpickr/dist/l10n'

const flatpickrLocales = flatpickrLocalesImport.default ?? flatpickrLocalesImport

import MonthSelect from 'flatpickr/dist/esm/plugins/monthSelect/index.js'
import WeekSelect from 'flatpickr/dist/esm/plugins/weekSelect/weekSelect.js'
import YearSelect from '../plugins/yearSelect.js'
import { parseTypedDate } from './typed-input.js'

dayjs.extend(advancedFormat)
dayjs.extend(customParseFormat)
dayjs.extend(localeData)
dayjs.extend(timezone)
dayjs.extend(utc)

window.dayjs = dayjs

function resolveLocale(localeConfig) {
  if (localeConfig === null || localeConfig === undefined) {
    return flatpickrLocales.en
  }

  if (typeof localeConfig === 'string') {
    return flatpickrLocales[localeConfig] ?? flatpickrLocales.en
  }

  if (typeof localeConfig === 'object') {
    const localeCode = localeConfig.locale ?? 'en'
    const baseLocale = flatpickrLocales[localeCode] ?? flatpickrLocales.en

    const { locale: _locale, ...overrides } = localeConfig

    return {
      ...baseLocale,
      ...overrides,
    }
  }

  return flatpickrLocales.en
}

function resolveDayjsLocale(localeConfig) {
  if (typeof localeConfig === 'string') {
    return locales[localeConfig] ?? locales.en
  }

  if (typeof localeConfig === 'object' && localeConfig?.locale) {
    return locales[localeConfig.locale] ?? locales.en
  }

  return locales.en
}

function normalizeState(state) {
  if (state === null || state === undefined || state === '') {
    return null
  }

  if (Array.isArray(state)) {
    const parts = state.filter((part) => part !== null && part !== undefined && part !== '')

    return parts.length ? parts : null
  }

  return state
}

function usesArrayState(attrs) {
  return Boolean(attrs?.asArray) && !attrs?.rangeEnd
}

function formatSelectedDatesAsArray(fp, selectedDates, attrs) {
  if (!selectedDates?.length || !fp) {
    return null
  }

  const dates =
    isRangeMode(attrs) && selectedDates.length >= 2
      ? sortSelectedDates(selectedDates)
      : selectedDates

  const format = fp.config.dateFormat ?? attrs.dateFormat ?? 'Y-m-d'

  return dates.map((date) => fp.formatDate(date, format))
}

function parseConstraintValue(value) {
  if (value === null || value === undefined || value === '') {
    return null
  }

  return value
}

function isRangeMode(attrs) {
  return attrs.mode === 'range' || attrs.rangePicker === true
}

function sortSelectedDates(selectedDates) {
  return [...selectedDates].sort((first, second) => first.getTime() - second.getTime())
}

function formatSelectedDates(fp, selectedDates, attrs) {
  if (!selectedDates?.length || !fp) {
    return null
  }

  const dates =
    isRangeMode(attrs) && selectedDates.length >= 2
      ? sortSelectedDates(selectedDates)
      : selectedDates

  const format = fp.config.dateFormat ?? attrs.dateFormat ?? 'Y-m-d'
  const separator = isRangeMode(attrs)
    ? (fp.l10n?.rangeSeparator ?? attrs.rangeSeparator ?? ' to ')
    : (attrs.conjunction ?? ', ')

  return dates.map((date) => fp.formatDate(date, format)).join(separator)
}

function setRangeDatesOnPicker(fp, dates, triggerChange = false) {
  // Keep the date the user is editing. Flatpickr's time inputs always write to
  // latestSelectedDateObj — after a reverse-order range pick the chronological
  // end is selectedDates[1], but the just-clicked (earlier) date must stay
  // latest or the next time change lands on the wrong day (#174).
  const editing = fp.latestSelectedDateObj
  const nextDates = dates.filter(Boolean)

  fp.selectedDates = nextDates
  fp.latestSelectedDateObj =
    editing && nextDates.includes(editing)
      ? editing
      : (nextDates[nextDates.length - 1] ?? undefined)

  fp.redraw()
  fp.updateValue(triggerChange)
}

export default function flatpickrComponent(state, attrs, rangeEndState = null) {
  const timezone = dayjs.tz.guess()

  return {
    state,
    rangeEndState,
    attrs,
    timezone,

    fp: null,
    visibilityObserver: null,
    isPickerUpdate: false,

    usesSplitRangeEnd: function () {
      return Boolean(this.attrs.rangeEnd) && isRangeMode(this.attrs)
    },

    getRangeSeparator: function () {
      return this.fp?.l10n?.rangeSeparator ?? this.attrs.rangeSeparator ?? ' to '
    },

    combineRangeState: function (start, end) {
      const normalizedStart = normalizeState(start)

      if (normalizedStart === null) {
        return null
      }

      const normalizedEnd = normalizeState(end)

      if (normalizedEnd === null) {
        return normalizedStart
      }

      return `${normalizedStart}${this.getRangeSeparator()}${normalizedEnd}`
    },

    getPickerStateValue: function () {
      if (!this.usesSplitRangeEnd()) {
        return normalizeState(this.state)
      }

      return this.combineRangeState(this.state, this.rangeEndState)
    },

    writePickerState: function (selectedDates) {
      this.isPickerUpdate = true

      if (!this.usesSplitRangeEnd()) {
        if (selectedDates.length === 0) {
          this.state = null
        } else if (usesArrayState(this.attrs) && (isRangeMode(this.attrs) || this.attrs.multiplePicker)) {
          this.state = formatSelectedDatesAsArray(this.fp, selectedDates, this.attrs)
        } else {
          this.state = formatSelectedDates(this.fp, selectedDates, this.attrs)
        }
      } else if (selectedDates.length === 0) {
        this.state = null
        this.rangeEndState = null
      } else if (selectedDates.length === 1) {
        // In-progress two-click: refresh displays only — do not clobber Livewire yet
        this.syncSplitRangeDisplays()

        this.$nextTick(() => {
          this.isPickerUpdate = false
        })

        return
      } else {
        const valueFormat = this.fp?.config?.dateFormat ?? this.attrs.dateFormat ?? 'Y-m-d'
        const sorted = sortSelectedDates(selectedDates)

        this.state = this.fp.formatDate(sorted[0], valueFormat)
        this.rangeEndState = this.fp.formatDate(sorted[1], valueFormat)
      }

      this.syncSplitRangeDisplays()

      this.$nextTick(() => {
        this.isPickerUpdate = false
      })
    },

    getDisplayFormat: function () {
      return (
        this.fp?.config?.altFormat ||
        this.attrs.altFormat ||
        this.fp?.config?.dateFormat ||
        this.attrs.dateFormat ||
        'Y-m-d'
      )
    },

    syncSplitRangeDisplays: function () {
      if (!this.usesSplitRangeEnd() || !this.fp) {
        return
      }

      const displayFormat = this.getDisplayFormat()
      const valueFormat = this.fp.config.dateFormat
      const startInput = this.$refs.rangeStartInput
      const endInput = this.$refs.rangeEndInput
      const dates = this.fp.selectedDates

      let startDate = null
      let endDate = null

      if (dates.length >= 2) {
        const sorted = sortSelectedDates(dates)
        startDate = sorted[0]
        endDate = sorted[1]
      } else if (dates.length === 1) {
        // Mid re-pick: show the new first click as start; keep committed end in the End box
        startDate = dates[0]
        if (normalizeState(this.rangeEndState)) {
          endDate = this.fp.parseDate(String(this.rangeEndState), valueFormat)
        }
      } else {
        if (normalizeState(this.state)) {
          startDate = this.fp.parseDate(String(this.state), valueFormat)
        }

        if (normalizeState(this.rangeEndState)) {
          endDate = this.fp.parseDate(String(this.rangeEndState), valueFormat)
        }
      }

      if (startInput) {
        startInput.value = startDate ? this.fp.formatDate(startDate, displayFormat) : ''
      }

      if (endInput) {
        endInput.value = endDate ? this.fp.formatDate(endDate, displayFormat) : ''
      }
    },

    /**
     * @param {'start'|'end'} from
     */
    prepareSplitRangeSelection: function (from) {
      if (!this.fp) {
        return
      }

      this._splitRangeReplaceEnd = false

      const valueFormat = this.fp.config.dateFormat
      const startValue = normalizeState(this.state)
      const endValue = normalizeState(this.rangeEndState)
      const startDate = startValue ? this.fp.parseDate(String(startValue), valueFormat) : null
      const endDate = endValue ? this.fp.parseDate(String(endValue), valueFormat) : null

      // End focused and start already set → next click completes/replaces the end
      if (from === 'end' && startDate) {
        if (endDate) {
          // Keep the committed range painted; the next day click replaces end only
          setRangeDatesOnPicker(this.fp, [
            new Date(startDate.getTime()),
            new Date(endDate.getTime()),
          ])
          this._splitRangeReplaceEnd = true
        } else {
          this.fp.selectedDates = [new Date(startDate.getTime())]
          this.fp.latestSelectedDateObj = this.fp.selectedDates[0]
          this.fp.redraw()
        }

        // Prefer end's month when end is set; otherwise stay on start
        this.fp.jumpToDate(endDate ?? startDate, false)

        return
      }

      // Both dates committed → show the range (Start click still begins a fresh pick)
      if (startDate && endDate) {
        setRangeDatesOnPicker(this.fp, [
          new Date(startDate.getTime()),
          new Date(endDate.getTime()),
        ])
        this.fp.jumpToDate(from === 'end' ? endDate : startDate, false)

        return
      }

      // Start focused (or End with no start) and incomplete state → fresh two-click range
      this.fp.clear(false)

      // End + empty start: neither side set → open on today
      if (from === 'end') {
        this.fp.jumpToDate(new Date(), false)
      }
    },

    /**
     * @param {'start'|'end'} from
     */
    openSharedRangePicker: function (from = 'start') {
      if (!this.fp) {
        return
      }

      // Same side, already open, mid two-click — don't reset the in-progress pick
      if (
        this.fp.isOpen &&
        this._splitRangeOpenFrom === from &&
        this.fp.selectedDates.length === 1
      ) {
        return
      }

      this._splitRangeOpenFrom = from

      const positionEl =
        from === 'end' ? this.$refs.rangeEndInput : this.$refs.rangeStartInput

      if (positionEl) {
        this.fp._positionElement = positionEl
      }

      this.prepareSplitRangeSelection(from)
      this.syncSplitRangeDisplays()

      if (!this.fp.isOpen) {
        this.fp.open()
      } else {
        this.fp.redraw()
      }
    },

    bindSplitRangeEndInputs: function () {
      if (!this.usesSplitRangeEnd() || !this.fp) {
        return
      }

      const startInput = this.$refs.rangeStartInput
      const endInput = this.$refs.rangeEndInput
      const visibleInputs = [startInput, endInput].filter(Boolean)

      // Clicks/focus on Start|End are outside the hidden host — tell flatpickr not to close
      this.fp.config.ignoredFocusElements = [
        ...(this.fp.config.ignoredFocusElements ?? []),
        ...visibleInputs,
      ]

      if (startInput) {
        startInput.addEventListener('focus', () => this.openSharedRangePicker('start'))
        startInput.addEventListener('click', () => this.openSharedRangePicker('start'))
      }

      if (endInput) {
        endInput.addEventListener('focus', () => this.openSharedRangePicker('end'))
        endInput.addEventListener('click', () => this.openSharedRangePicker('end'))
      }
    },

    init: function () {
      this.initWhenVisible()

      this.$watch('state', (value) => {
        if (this.isPickerUpdate) {
          return
        }

        this.syncPickerFromState(this.usesSplitRangeEnd() ? this.getPickerStateValue() : value)
      })

      if (this.usesSplitRangeEnd()) {
        this.$watch('rangeEndState', () => {
          if (this.isPickerUpdate) {
            return
          }

          this.syncPickerFromState(this.getPickerStateValue())
        })
      }

      this.registerModalListeners()
    },

    registerModalListeners: function () {
      const initIfNeeded = () => {
        if (!this.fp && this.isElementVisible()) {
          this.initFlatpickr()
        }
      }

      ;['modal-opened', 'ax-modal-opened', 'opened-form-component-action-modal'].forEach((eventName) => {
        window.addEventListener(eventName, initIfNeeded)
      })
    },

    isElementVisible: function () {
      return this.$el && this.$el.offsetParent !== null
    },

    initWhenVisible: function () {
      if (this.isElementVisible()) {
        this.initFlatpickr()

        return
      }

      if (typeof IntersectionObserver === 'undefined') {
        return
      }

      this.visibilityObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting && !this.fp) {
            this.initFlatpickr()
            this.visibilityObserver?.disconnect()
          }
        })
      })

      this.visibilityObserver.observe(this.$el)
    },

    setPickerState: function (selectedDates) {
      if (isRangeMode(this.attrs) && selectedDates.length >= 2) {
        selectedDates = sortSelectedDates(selectedDates)

        if (this.fp) {
          setRangeDatesOnPicker(this.fp, selectedDates)
        }
      }

      this.writePickerState(selectedDates)
    },

    initFlatpickr: function () {
      if (this.fp) {
        this.fp.destroy()
        this.fp = null
      }

      const localeConfig = this.attrs.locale ?? 'en'
      const customLocale = resolveLocale(localeConfig)
      const plugins = []

      if (this.attrs.monthPicker) {
        plugins.push(
          new MonthSelect({
            shorthand: this.attrs.monthPickerShorthand || false,
            dateFormat: this.attrs.dateFormat || 'Y-m',
            altFormat: this.attrs.altFormat || 'F Y',
          }),
        )
      } else if (this.attrs.yearPicker) {
        plugins.push(
          new YearSelect({
            dateFormat: this.attrs.dateFormat || 'Y',
            altFormat: this.attrs.altFormat || 'Y',
          }),
        )
      } else if (this.attrs.weekPicker) {
        plugins.push(new WeekSelect({}))
      }

      const minDate = parseConstraintValue(this.$refs.minDate?.value ?? this.attrs.minDate)
      const maxDate = parseConstraintValue(this.$refs.maxDate?.value ?? this.attrs.maxDate)

      let disabledDates = this.attrs.disable ?? []

      if (this.$refs.disabledDates?.value) {
        try {
          disabledDates = JSON.parse(this.$refs.disabledDates.value) ?? disabledDates
        } catch (error) {
          disabledDates = this.attrs.disable ?? []
        }
      }

      const initialState = this.getPickerStateValue()
      const splitRangeEnd = this.usesSplitRangeEnd()
      const hostInput = splitRangeEnd ? this.$refs.pickerInput : this.$refs.input

      const config = {
        disableMobile: true,
        initialDate: initialState,
        defaultDate: initialState,
        static: false,
        ...this.attrs,
        // Split rangeEnd: hidden host + two visible Start/End displays we control.
        altInput: splitRangeEnd ? false : (this.attrs.altInput ?? true),
        clickOpens: splitRangeEnd ? false : (this.attrs.clickOpens ?? true),
        allowInput: splitRangeEnd ? false : Boolean(this.attrs.allowInput),
        positionElement: splitRangeEnd
          ? (this.$refs.rangeStartInput ?? this.$el)
          : undefined,
        ignoredFocusElements: splitRangeEnd
          ? [this.$refs.rangeStartInput, this.$refs.rangeEndInput].filter(Boolean)
          : (this.attrs.ignoredFocusElements ?? []),
        minDate,
        maxDate,
        disable: disabledDates,
        locale: customLocale,
        plugins,
        onChange: (selectedDates, dateStr) => {
          if (this.attrs.yearPicker && selectedDates.length > 0) {
            this.state = String(selectedDates[0].getFullYear())

            return
          }

          if (selectedDates.length === 0) {
            this._splitRangeReplaceEnd = false
            this.setPickerState([])

            return
          }

          // End focus with a painted committed range: Flatpickr resets to the
          // clicked day alone — re-arm start and treat that click as the new end.
          if (
            this.usesSplitRangeEnd() &&
            this._splitRangeReplaceEnd &&
            this._splitRangeOpenFrom === 'end' &&
            selectedDates.length === 1
          ) {
            const valueFormat = this.fp.config.dateFormat
            const startValue = normalizeState(this.state)
            const startDate = startValue
              ? this.fp.parseDate(String(startValue), valueFormat)
              : null

            if (startDate) {
              this._splitRangeReplaceEnd = false
              const nextDates = sortSelectedDates([
                new Date(startDate.getTime()),
                new Date(selectedDates[0].getTime()),
              ])

              setRangeDatesOnPicker(this.fp, nextDates)
              this.setPickerState(nextDates)

              return
            }
          }

          this._splitRangeReplaceEnd = false
          this.setPickerState(selectedDates)
        },
        onValueUpdate: () => {
          this.syncSplitRangeDisplays()
        },
        onOpen: () => {
          this.syncSplitRangeDisplays()
        },
        onClose: () => {
          this._splitRangeReplaceEnd = false

          // Incomplete range (0–1 dates): keep Livewire as-is and restore displays
          if (this.usesSplitRangeEnd() && this.fp.selectedDates.length < 2) {
            this.revertSplitRangeToCommittedState()

            return
          }

          this.syncStateFromPicker()
          this.syncSplitRangeDisplays()
        },
      }

      dayjs.locale(resolveDayjsLocale(localeConfig))
      flatpickr.localize(customLocale)

      this.fp = flatpickr(hostInput, config)

      if (!splitRangeEnd) {
        this.bindManualInputEvents()
      }

      this.bindSplitRangeEndInputs()

      if (initialState) {
        this.syncPickerFromState(initialState)
      }

      this.syncSplitRangeDisplays()

      // Entangle can settle after first paint — re-apply combined range + displays
      this.$nextTick(() => {
        if (!this.usesSplitRangeEnd()) {
          return
        }

        const committed = this.getPickerStateValue()

        if (committed) {
          this.syncPickerFromState(committed)
        }

        this.syncSplitRangeDisplays()
      })
    },

    bindManualInputEvents: function () {
      if (!this.fp) {
        return
      }

      const inputs = [this.fp.altInput, this.fp.input].filter(Boolean)
      const calendar = this.fp.calendarContainer

      // A click into the calendar blurs the text box first. Committing the
      // typed text at that moment redraws the calendar between mousedown and
      // mouseup, so the click lands on a replaced element and nothing is
      // selected — every day had to be clicked twice. While the pointer is
      // down inside the calendar the blur is left alone; the selection (or
      // onClose) commits the value.
      let pointerInCalendar = false

      calendar?.addEventListener(
        'mousedown',
        () => {
          pointerInCalendar = true

          document.addEventListener(
            'mouseup',
            () => setTimeout(() => (pointerInCalendar = false)),
            { once: true, capture: true },
          )
        },
        true,
      )

      const leavesForCalendar = (event) =>
        pointerInCalendar || (event.relatedTarget && calendar?.contains(event.relatedTarget))

      // flatpickr parses typed text with its own blur and Enter handlers, which
      // run before any listener on the input itself. Capturing on the wrapper
      // lets the text be rewritten into the input's format before that happens.
      this.$el?.addEventListener(
        'blur',
        (event) => {
          if (inputs.includes(event.target) && !leavesForCalendar(event)) {
            this.normalizeTypedInput(event.target)
          }
        },
        true,
      )

      this.$el?.addEventListener(
        'keydown',
        (event) => {
          if (event.key === 'Enter' && inputs.includes(event.target)) {
            this.normalizeTypedInput(event.target)
          }
        },
        true,
      )

      inputs.forEach((input) => {
        input.addEventListener('blur', (event) => {
          if (leavesForCalendar(event)) {
            return
          }

          this.commitManualInput()
        })
      })
    },

    normalizeTypedInput: function (input) {
      if (!this.fp || isRangeMode(this.attrs) || input.value === '') {
        return
      }

      if (!this.attrs.allowInput && !this.attrs.timePicker) {
        return
      }

      const ownFormat = input === this.fp.altInput ? this.fp.config.altFormat : this.fp.config.dateFormat
      const parsed = parseTypedDate(this.fp, input.value, [ownFormat, this.fp.config.dateFormat])

      if (parsed) {
        input.value = this.fp.formatDate(parsed, ownFormat)
      }
    },

    revertSplitRangeToCommittedState: function () {
      if (!this.fp || !this.usesSplitRangeEnd()) {
        return
      }

      const committed = this.getPickerStateValue()

      if (committed) {
        this.syncPickerFromState(committed)
      } else {
        this.fp.clear(false)
      }

      this.syncSplitRangeDisplays()
    },

    syncStateFromPicker: function () {
      if (!this.fp) {
        return
      }

      if (this.usesSplitRangeEnd() && this.fp.selectedDates.length < 2) {
        this.revertSplitRangeToCommittedState()

        return
      }

      if (isRangeMode(this.attrs)) {
        this.setPickerState(this.fp.selectedDates)

        return
      }

      this.commitManualInput()
    },

    commitManualInput: function () {
      if (!this.fp) {
        return
      }

      if (isRangeMode(this.attrs)) {
        this.setPickerState(this.fp.selectedDates)

        return
      }

      const inputValue = this.fp.altInput?.value ?? this.fp.input.value

      if (inputValue === '') {
        this.fp.clear()
        this.state = null

        return
      }

      if (!this.attrs.allowInput && !this.attrs.timePicker) {
        return
      }

      const formats = this.fp.altInput
        ? [this.fp.config.altFormat, this.fp.config.dateFormat]
        : [this.fp.config.dateFormat]
      const parsed = parseTypedDate(this.fp, inputValue, formats)

      if (!parsed) {
        return
      }

      this.fp.setDate(parsed, false)

      if (this.attrs.yearPicker) {
        this.state = String(parsed.getFullYear())

        return
      }

      this.state = this.fp.input.value
    },

    syncPickerFromState: function (value) {
      if (!this.fp) {
        return
      }

      const normalized = normalizeState(value)

      if (normalized === null) {
        this.fp.clear()
        this.syncSplitRangeDisplays()

        return
      }

      if (isRangeMode(this.attrs) || this.attrs.multiplePicker) {
        const format = this.fp.config.dateFormat
        let parts = null

        if (Array.isArray(normalized)) {
          parts = normalized.map((part) => String(part).trim()).filter(Boolean)
        } else if (typeof normalized === 'string' && isRangeMode(this.attrs)) {
          const separator = this.fp.l10n?.rangeSeparator ?? this.attrs.rangeSeparator ?? ' to '

          if (normalized.includes(separator)) {
            parts = normalized.split(separator).map((part) => part.trim()).filter(Boolean)
          }
        } else if (typeof normalized === 'string' && this.attrs.multiplePicker) {
          const separator = this.attrs.conjunction ?? ', '
          parts = normalized.split(separator).map((part) => part.trim()).filter(Boolean)
        }

        if (parts?.length) {
          const dates = parts.map((part) => this.fp.parseDate(part, format)).filter(Boolean)

          if (isRangeMode(this.attrs) && dates.length >= 2) {
            const sortedDates = sortSelectedDates(dates)

            setRangeDatesOnPicker(this.fp, sortedDates)

            const sortedState = usesArrayState(this.attrs)
              ? formatSelectedDatesAsArray(this.fp, sortedDates, this.attrs)
              : formatSelectedDates(this.fp, sortedDates, this.attrs)

            const stateMatches = usesArrayState(this.attrs)
              ? Array.isArray(normalized) &&
                normalized.length === sortedState.length &&
                normalized.every((value, index) => value === sortedState[index])
              : sortedState === normalized

            if (!stateMatches) {
              this.writePickerState(sortedDates)

              return
            }

            this.syncSplitRangeDisplays()

            return
          }

          if (dates.length) {
            this.fp.setDate(dates, false)
            this.syncSplitRangeDisplays()

            return
          }
        }
      }

      this.fp.setDate(normalized, false)
      this.syncSplitRangeDisplays()
    },
  }
}

const locales = {
  ar: require('dayjs/locale/ar'),
  bs: require('dayjs/locale/bs'),
  ca: require('dayjs/locale/ca'),
  ckb: require('dayjs/locale/ku'),
  cs: require('dayjs/locale/cs'),
  cy: require('dayjs/locale/cy'),
  da: require('dayjs/locale/da'),
  de: require('dayjs/locale/de'),
  en: require('dayjs/locale/en'),
  es: require('dayjs/locale/es'),
  et: require('dayjs/locale/et'),
  fa: require('dayjs/locale/fa'),
  fi: require('dayjs/locale/fi'),
  fr: require('dayjs/locale/fr'),
  hi: require('dayjs/locale/hi'),
  hu: require('dayjs/locale/hu'),
  hy: require('dayjs/locale/hy-am'),
  id: require('dayjs/locale/id'),
  it: require('dayjs/locale/it'),
  ja: require('dayjs/locale/ja'),
  ka: require('dayjs/locale/ka'),
  km: require('dayjs/locale/km'),
  ku: require('dayjs/locale/ku'),
  lt: require('dayjs/locale/lt'),
  lv: require('dayjs/locale/lv'),
  ms: require('dayjs/locale/ms'),
  my: require('dayjs/locale/my'),
  nl: require('dayjs/locale/nl'),
  no: require('dayjs/locale/nb'),
  pl: require('dayjs/locale/pl'),
  pt_BR: require('dayjs/locale/pt-br'),
  pt_PT: require('dayjs/locale/pt'),
  ro: require('dayjs/locale/ro'),
  ru: require('dayjs/locale/ru'),
  sv: require('dayjs/locale/sv'),
  th: require('dayjs/locale/th'),
  tr: require('dayjs/locale/tr'),
  uk: require('dayjs/locale/uk'),
  vi: require('dayjs/locale/vi'),
  zh_CN: require('dayjs/locale/zh-cn'),
  zh_TW: require('dayjs/locale/zh-tw'),
}
