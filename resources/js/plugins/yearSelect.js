/**
 * Flatpickr YearSelect plugin — two-decade navigation + 4×5 year grid.
 * Modeled on Flatpickr's MonthSelect plugin (no upstream yearSelect exists).
 */

const YEARS_PER_PAGE = 20 // 4×5 — two decades per page
const NAV_STEP = 20
const GRID_COLS = 4

const defaultConfig = {
  dateFormat: 'Y',
  altFormat: 'Y',
  theme: 'light',
}

function clearNode(node) {
  while (node.firstChild) {
    node.removeChild(node.firstChild)
  }
}

function getEventTarget(event) {
  return event.target
}

function yearSelectPlugin(pluginConfig = {}) {
  const config = { ...defaultConfig, ...pluginConfig }

  return function (fp) {
    fp.config.dateFormat = config.dateFormat
    fp.config.altFormat = config.altFormat

    const self = {
      yearsContainer: null,
      decadeLabel: null,
    }

    function getWindowStart(year = fp.currentYear) {
      return Math.floor(year / NAV_STEP) * NAV_STEP
    }

    function clearUnnecessaryDOMElements() {
      if (!fp.rContainer) {
        return
      }

      clearNode(fp.rContainer)

      for (let index = 0; index < fp.monthElements.length; index++) {
        const element = fp.monthElements[index]

        if (!element.parentNode) {
          continue
        }

        element.parentNode.removeChild(element)
      }
    }

    function setupHeader() {
      // Keep the decade label outside .numInputWrapper — Flatpickr styles
      // wrapper spans as spinner arrows (opacity: 0 until hover).
      const currentMonth = fp.currentYearElement?.closest('.flatpickr-current-month')
        ?? fp.calendarContainer?.querySelector('.flatpickr-current-month')

      if (fp.currentYearElement?.parentNode) {
        fp.currentYearElement.parentNode.style.display = 'none'
      }

      if (currentMonth && !self.decadeLabel) {
        self.decadeLabel = fp._createElement('span', 'flatpickr-yearSelect-decade')
        currentMonth.appendChild(self.decadeLabel)
      }

      updateDecadeLabel()
    }

    function updateDecadeLabel() {
      if (!self.decadeLabel) {
        return
      }

      const start = getWindowStart()
      self.decadeLabel.textContent = `${start} – ${start + YEARS_PER_PAGE - 1}`
    }

    function build() {
      if (!fp.rContainer) {
        return
      }

      setupHeader()
      self.yearsContainer = fp._createElement('div', 'flatpickr-yearSelect-years')
      self.yearsContainer.tabIndex = -1
      buildYears()
      fp.rContainer.appendChild(self.yearsContainer)
      fp.calendarContainer.classList.add(`flatpickr-yearSelect-theme-${config.theme}`)
      fp.calendarContainer.classList.add('flatpickr-yearSelect')
    }

    function buildYears() {
      if (!self.yearsContainer) {
        return
      }

      clearNode(self.yearsContainer)
      updateDecadeLabel()

      const start = getWindowStart()
      const frag = document.createDocumentFragment()
      const today = new Date()

      for (let i = 0; i < YEARS_PER_PAGE; i++) {
        const year = start + i
        const date = new Date(year, 0, 1)
        const cell = fp.createDay('flatpickr-yearSelect-year', date, 0, i)

        if (year === today.getFullYear()) {
          cell.classList.add('today')
        }

        cell.textContent = String(year)
        cell.addEventListener('click', selectYearCell)
        frag.appendChild(cell)
      }

      self.yearsContainer.appendChild(frag)
      updateNavDisabled(start)
      setCurrentlySelected()
    }

    function updateNavDisabled(start) {
      const minY = fp.config.minDate ? fp.config.minDate.getFullYear() : null
      const maxY = fp.config.maxDate ? fp.config.maxDate.getFullYear() : null

      if (minY !== null && start - NAV_STEP + YEARS_PER_PAGE - 1 < minY) {
        fp.prevMonthNav.classList.add('flatpickr-disabled')
      } else {
        fp.prevMonthNav.classList.remove('flatpickr-disabled')
      }

      if (maxY !== null && start + NAV_STEP > maxY) {
        fp.nextMonthNav.classList.add('flatpickr-disabled')
      } else {
        fp.nextMonthNav.classList.remove('flatpickr-disabled')
      }
    }

    function bindEvents() {
      fp._bind(fp.prevMonthNav, 'click', (e) => {
        e.preventDefault()
        e.stopPropagation()

        if (fp.prevMonthNav.classList.contains('flatpickr-disabled')) {
          return
        }

        fp.changeYear(fp.currentYear - NAV_STEP)
        buildYears()
      })

      fp._bind(fp.nextMonthNav, 'click', (e) => {
        e.preventDefault()
        e.stopPropagation()

        if (fp.nextMonthNav.classList.contains('flatpickr-disabled')) {
          return
        }

        fp.changeYear(fp.currentYear + NAV_STEP)
        buildYears()
      })

      fp._bind(self.yearsContainer, 'mouseover', (e) => {
        if (fp.config.mode === 'range') {
          fp.onMouseOver(getEventTarget(e), 'flatpickr-yearSelect-year')
        }
      })
    }

    function setCurrentlySelected() {
      if (!fp.rContainer || !fp.selectedDates.length) {
        return
      }

      const currentlySelected = fp.rContainer.querySelectorAll(
        '.flatpickr-yearSelect-year.selected',
      )

      for (let index = 0; index < currentlySelected.length; index++) {
        currentlySelected[index].classList.remove('selected')
      }

      const selectedYears = new Set(
        fp.selectedDates.map((d) => d.getFullYear()),
      )

      const cells = fp.rContainer.querySelectorAll('.flatpickr-yearSelect-year')

      cells.forEach((cell) => {
        if (selectedYears.has(cell.dateObj.getFullYear())) {
          cell.classList.add('selected')
        }
      })
    }

    function selectYearCell(e) {
      e.preventDefault()
      e.stopPropagation()

      const eventTarget = getEventTarget(e)

      if (!(eventTarget instanceof Element)) {
        return
      }

      if (eventTarget.classList.contains('flatpickr-disabled')) {
        return
      }

      if (eventTarget.classList.contains('notAllowed')) {
        return
      }

      setYear(eventTarget.dateObj)

      if (fp.config.closeOnSelect) {
        const single = fp.config.mode === 'single'
        const range = fp.config.mode === 'range' && fp.selectedDates.length === 2

        if (single || range) {
          fp.close()
        }
      }
    }

    function setYear(date) {
      const selectedDate = new Date(date.getFullYear(), 0, 1)
      let selectedDates = []

      switch (fp.config.mode) {
        case 'single':
          selectedDates = [selectedDate]
          break
        case 'multiple':
          selectedDates = fp.selectedDates
            .filter((d) => d.getFullYear() !== selectedDate.getFullYear())
            .concat(
              fp.selectedDates.some((d) => d.getFullYear() === selectedDate.getFullYear())
                ? []
                : [selectedDate],
            )
          break
        case 'range':
          if (fp.selectedDates.length === 2) {
            selectedDates = [selectedDate]
          } else {
            selectedDates = fp.selectedDates.concat([selectedDate])
            selectedDates.sort((a, b) => a.getTime() - b.getTime())
          }
          break
        default:
          selectedDates = [selectedDate]
      }

      fp.setDate(selectedDates, true)
      setCurrentlySelected()
    }

    const shifts = {
      37: -1,
      39: 1,
      40: GRID_COLS,
      38: -GRID_COLS,
    }

    function onKeyDown(_, __, ___, e) {
      const shouldMove = shifts[e.keyCode] !== undefined

      if (!shouldMove && e.keyCode !== 13) {
        return
      }

      if (!fp.rContainer || !self.yearsContainer) {
        return
      }

      const currentlySelected = fp.rContainer.querySelector(
        '.flatpickr-yearSelect-year.selected',
      )
      let index = Array.prototype.indexOf.call(
        self.yearsContainer.children,
        document.activeElement,
      )

      if (index === -1) {
        const target = currentlySelected || self.yearsContainer.firstElementChild
        target.focus()
        index = target.$i
      }

      if (shouldMove) {
        self.yearsContainer.children[
          (YEARS_PER_PAGE + index + shifts[e.keyCode]) % YEARS_PER_PAGE
        ].focus()
      } else if (
        e.keyCode === 13 &&
        self.yearsContainer.contains(document.activeElement)
      ) {
        setYear(document.activeElement.dateObj)
      }
    }

    function closeHook() {
      if (fp.config?.mode === 'range' && fp.selectedDates.length === 1) {
        fp.clear(false)
      }

      if (!fp.selectedDates.length) {
        buildYears()
      }
    }

    function stubCurrentMonth() {
      config._stubbedCurrentMonth = fp._initialDate.getMonth()
      fp._initialDate.setMonth(0)
      fp.currentMonth = 0
    }

    function unstubCurrentMonth() {
      if (config._stubbedCurrentMonth === undefined) {
        return
      }

      fp._initialDate.setMonth(config._stubbedCurrentMonth)
      fp.currentMonth = config._stubbedCurrentMonth
      delete config._stubbedCurrentMonth
    }

    function destroyPluginInstance() {
      if (self.yearsContainer !== null) {
        const years = self.yearsContainer.querySelectorAll('.flatpickr-yearSelect-year')

        for (let index = 0; index < years.length; index++) {
          years[index].removeEventListener('click', selectYearCell)
        }
      }

      if (self.decadeLabel?.parentNode) {
        self.decadeLabel.parentNode.removeChild(self.decadeLabel)
        self.decadeLabel = null
      }

      if (fp.currentYearElement?.parentNode) {
        fp.currentYearElement.parentNode.style.display = ''
      }
    }

    return {
      onParseConfig() {
        fp.config.enableTime = false
      },
      onValueUpdate: setCurrentlySelected,
      onKeyDown,
      onReady: [
        stubCurrentMonth,
        clearUnnecessaryDOMElements,
        build,
        bindEvents,
        setCurrentlySelected,
        () => {
          fp.config.onClose.push(closeHook)
          fp.loadedPlugins.push('yearSelect')
        },
      ],
      onDestroy: [
        unstubCurrentMonth,
        destroyPluginInstance,
        () => {
          fp.config.onClose = fp.config.onClose.filter((hook) => hook !== closeHook)
        },
      ],
    }
  }
}

export default yearSelectPlugin
