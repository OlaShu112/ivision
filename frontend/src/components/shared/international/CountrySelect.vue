<script setup>
import {
  computed,
  ref,
  watch,
  nextTick,
  onMounted,
  onBeforeUnmount,
  useId,
} from 'vue'

import {
  ChevronDown,
  Search,
  Check,
  Globe2,
} from 'lucide-vue-next'

import {
  getLegalCountry,
  searchLegalCountries,
  getTelephoneRegion,
  searchTelephoneRegions,
} from '../../../utils/international/countries.js'

import 'flag-icons/css/flag-icons.min.css'

/*
|--------------------------------------------------------------------------
| IVISION Shared International Country Selector
|--------------------------------------------------------------------------
*/

const props = defineProps({
  modelValue: {
    type: String,
    default: '',
  },

  label: {
    type: String,
    default: 'Country',
  },

  placeholder: {
    type: String,
    default: 'Select country',
  },

  required: {
    type: Boolean,
    default: false,
  },

  disabled: {
    type: Boolean,
    default: false,
  },

  error: {
    type: String,
    default: '',
  },

  showDialCode: {
    type: Boolean,
    default: false,
  },

  compact: {
    type: Boolean,
    default: false,
  },

  referenceType: {
    type: String,
    default: 'legal',
    validator: value =>
      ['legal', 'telephone'].includes(value),
  },
})

const emit = defineEmits([
  'update:modelValue',
  'change',
])

/*
|--------------------------------------------------------------------------
| Component State
|--------------------------------------------------------------------------
*/

const uid = useId()

const root = ref(null)
const trigger = ref(null)
const searchInput = ref(null)

const opened = ref(false)
const search = ref('')
const activeIndex = ref(-1)

/*
|--------------------------------------------------------------------------
| Computed Properties
|--------------------------------------------------------------------------
*/

const selectedCountry = computed(() =>
  props.referenceType === 'telephone'
    ? getTelephoneRegion(props.modelValue)
    : getLegalCountry(props.modelValue)
)

const filteredCountries = computed(() =>
  props.referenceType === 'telephone'
    ? searchTelephoneRegions(search.value)
    : searchLegalCountries(search.value)
)

/*
|--------------------------------------------------------------------------
| Watchers
|--------------------------------------------------------------------------
*/

watch(search, () => {
  if (!opened.value) return

  activeIndex.value =
    filteredCountries.value.length ? 0 : -1
})

watch(
  () => props.disabled,
  disabled => {
    if (disabled) {
      closeDropdown()
    }
  }
)

/*
|--------------------------------------------------------------------------
| Dropdown Management
|--------------------------------------------------------------------------
*/

async function openDropdown() {
  if (props.disabled) return

  search.value = ''
  opened.value = true

  await nextTick()

  activeIndex.value =
    filteredCountries.value.findIndex(
      country =>
        country.code === selectedCountry.value?.code
    )

  if (
    activeIndex.value < 0 &&
    filteredCountries.value.length
  ) {
    activeIndex.value = 0
  }

  searchInput.value?.focus()

  scrollActiveIntoView()
}

function closeDropdown(restoreFocus = false) {
  opened.value = false
  search.value = ''
  activeIndex.value = -1

  if (restoreFocus) {
    trigger.value?.focus()
  }
}

function toggleDropdown() {
  if (opened.value) {
    closeDropdown()
  } else {
    openDropdown()
  }
}

/*
|--------------------------------------------------------------------------
| Country Selection
|--------------------------------------------------------------------------
*/

function selectCountry(country) {
  if (!country || props.disabled) return

  emit('update:modelValue', country.code)

  emit('change', country)

  closeDropdown(true)
}

/*
|--------------------------------------------------------------------------
| Active Option Scrolling
|--------------------------------------------------------------------------
*/

function scrollActiveIntoView() {
  nextTick(() => {
    root.value
      ?.querySelector('[data-active="true"]')
      ?.scrollIntoView({
        block: 'nearest',
      })
  })
}

/*
|--------------------------------------------------------------------------
| Keyboard Navigation
|--------------------------------------------------------------------------
*/

function handleKeydown(event) {
  if (props.disabled) return

  if (
    event.key === 'Escape' &&
    opened.value
  ) {
    event.preventDefault()

    closeDropdown(true)

    return
  }

  if (
    event.key === 'Tab' &&
    opened.value
  ) {
    closeDropdown(true)

    return
  }

  if (event.key === 'ArrowDown') {
    event.preventDefault()

    if (!opened.value) {
      openDropdown()
      return
    }

    if (!filteredCountries.value.length) {
      return
    }

    activeIndex.value = Math.min(
      activeIndex.value + 1,
      filteredCountries.value.length - 1
    )

    scrollActiveIntoView()
  }

  if (
    event.key === 'ArrowUp' &&
    opened.value
  ) {
    event.preventDefault()

    if (!filteredCountries.value.length) {
      return
    }

    activeIndex.value = Math.max(
      activeIndex.value - 1,
      0
    )

    scrollActiveIntoView()
  }

  if (
    event.key === 'Enter' &&
    opened.value
  ) {
    event.preventDefault()

    selectCountry(
      filteredCountries.value[activeIndex.value]
    )
  }
}

/*
|--------------------------------------------------------------------------
| Outside Click and Focus Detection
|--------------------------------------------------------------------------
*/

function handleOutsideClick(event) {
  if (!root.value?.contains(event.target)) {
    closeDropdown()
  }
}

function handleFocusOut(event) {
  if (
    event.relatedTarget &&
    !root.value?.contains(event.relatedTarget)
  ) {
    closeDropdown()
  }
}

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(() => {
  document.addEventListener(
    'pointerdown',
    handleOutsideClick
  )
})

onBeforeUnmount(() => {
  document.removeEventListener(
    'pointerdown',
    handleOutsideClick
  )
})
</script>

<template>
  <div
    ref="root"
    class="iv-country-select"
    @keydown="handleKeydown"
    @focusout="handleFocusOut"
  >
    <!-- Country Label -->

    <label
      v-if="label"
      :id="`${uid}-label`"
      :for="`${uid}-trigger`"
      class="iv-country-label"
    >
      {{ label }}

      <span
        v-if="required"
        class="iv-country-required"
      >
        *
      </span>
    </label>

    <!-- Country Selector Trigger -->

    <button
      :id="`${uid}-trigger`"
      ref="trigger"
      type="button"
      class="iv-country-trigger"
      :class="{
        'has-error': error,
        'is-open': opened,
      }"
      :disabled="disabled"
      :aria-expanded="opened"
      :aria-invalid="Boolean(error)"
      :aria-controls="
        opened ? `${uid}-list` : undefined
      "
      :aria-describedby="
        error ? `${uid}-error` : undefined
      "
      :aria-label="
        `${label || 'Country'}${required ? ', required' : ''}: ${
          selectedCountry?.name || placeholder
        }`
      "
      aria-haspopup="listbox"
      @click="toggleDropdown"
    >
      <!-- Selected Country -->

      <template v-if="selectedCountry">
        <span
          :class="[
            'fi',
            `fi-${selectedCountry.flag}`,
          ]"
          class="iv-country-flag"
          aria-hidden="true"
        />

        <span v-if="!compact" class="iv-country-selected-name">
          {{ selectedCountry.name }}
        </span>

        <span v-if="!compact" class="iv-country-code">
          {{ selectedCountry.code }}
        </span>

        <span
          v-if="(showDialCode || compact) && selectedCountry.dialCode"
          class="iv-country-dial-code"
        >
          {{ selectedCountry.dialCode }}
        </span>
      </template>

      <!-- Empty Selection -->

      <template v-else>
        <Globe2
          :size="18"
          class="iv-country-globe"
          aria-hidden="true"
        />

        <span class="iv-country-placeholder">
          {{ placeholder }}
        </span>
      </template>

      <ChevronDown
        :size="17"
        class="iv-country-chevron"
        :class="{ rotated: opened }"
        aria-hidden="true"
      />
    </button>

    <!-- Country Dropdown -->

    <div
      v-if="opened"
      class="iv-country-dropdown"
    >
      <!-- Search Input -->

      <div class="iv-country-search">
        <Search
          :size="17"
          aria-hidden="true"
        />

        <input
          ref="searchInput"
          v-model="search"
          type="text"
          placeholder="Search country or code..."
          aria-label="Search countries"
          role="combobox"
          aria-autocomplete="list"
          :aria-expanded="opened"
          :aria-controls="`${uid}-list`"
          :aria-activedescendant="
            activeIndex >= 0 &&
            filteredCountries[activeIndex]
              ? `${uid}-${filteredCountries[activeIndex].code}`
              : undefined
          "
          autocomplete="off"
        />
      </div>

      <!-- Country Options -->

      <div
        :id="`${uid}-list`"
        class="iv-country-options"
        role="listbox"
        :aria-label="label || 'Countries'"
        :aria-required="required"
      >
        <div
          v-for="(country, index) in filteredCountries"
          :id="`${uid}-${country.code}`"
          :key="country.code"
          role="option"
          :aria-selected="
            selectedCountry?.code === country.code
          "
          :data-active="activeIndex === index"
          class="iv-country-option"
          :class="{
            'is-active': activeIndex === index,
            'is-selected':
              selectedCountry?.code === country.code,
          }"
          @mouseenter="activeIndex = index"
          @mousedown.prevent
          @click="selectCountry(country)"
        >
          <!-- Country Flag -->

          <span
            :class="[
              'fi',
              `fi-${country.flag}`,
            ]"
            class="iv-country-flag"
            aria-hidden="true"
          />

          <!-- Country Information -->

          <div class="iv-country-option-content">
            <span class="iv-country-option-name">
              {{ country.name }}
            </span>

            <span class="iv-country-option-code">
              {{ country.code }}
            </span>
          </div>

          <!-- Optional Dialling Code -->

          <span
            v-if="showDialCode"
            class="iv-country-dial-code"
          >
            {{ country.dialCode }}
          </span>

          <!-- Selected Indicator -->

          <Check
            v-if="
              selectedCountry?.code === country.code
            "
            :size="17"
            class="iv-country-check"
            aria-hidden="true"
          />
        </div>
      </div>

      <!-- Empty Search Results -->

      <div
        v-if="!filteredCountries.length"
        class="iv-country-empty"
        role="status"
      >
        <Globe2
          :size="26"
          aria-hidden="true"
        />

        <span>
          No matching countries found.
        </span>
      </div>

      <!-- Dropdown Footer -->

      <div
        class="iv-country-footer"
        aria-live="polite"
      >
        {{ filteredCountries.length }}
        countries and regions
      </div>
    </div>

    <!-- Validation Error -->

    <p
      v-if="error"
      :id="`${uid}-error`"
      class="iv-country-error"
      role="alert"
    >
      {{ error }}
    </p>
  </div>
</template>

<style scoped>
/*
|--------------------------------------------------------------------------
| Component Container
|--------------------------------------------------------------------------
*/

.iv-country-select {
  position: relative;
  width: 100%;
  min-width: 0;
  font-family: inherit;
}

/*
|--------------------------------------------------------------------------
| Label
|--------------------------------------------------------------------------
*/

.iv-country-label {
  display: block;
  margin-bottom: 8px;
  font-size: 13px;
  font-weight: 600;
  color: var(--ivision-text, #334155);
}

.iv-country-required {
  margin-left: 2px;
  color: #dc2626;
}

/*
|--------------------------------------------------------------------------
| Selector Trigger
|--------------------------------------------------------------------------
*/

.iv-country-trigger {
  display: flex;
  align-items: center;
  gap: 10px;

  width: 100%;
  min-height: 46px;

  padding: 11px 13px;

  border: 1px solid #dbe2ea;
  border-radius: 8px;

  background: #ffffff;
  color: #0f172a;

  font: inherit;
  font-size: 14px;
  text-align: left;

  cursor: pointer;

  transition:
    border-color 150ms ease,
    box-shadow 150ms ease;
}

.iv-country-trigger:hover:not(:disabled) {
  border-color: #94a3b8;
}

.iv-country-trigger:focus-visible,
.iv-country-trigger.is-open {
  outline: none;
  border-color: #2563eb;

  box-shadow:
    0 0 0 3px rgb(37 99 235 / 10%);
}

.iv-country-trigger:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background: #f8fafc;
}

.iv-country-trigger.has-error {
  border-color: #dc2626;
}

.iv-country-trigger.has-error:focus-visible {
  box-shadow:
    0 0 0 3px rgb(220 38 38 / 10%);
}

/*
|--------------------------------------------------------------------------
| Country Flag
|--------------------------------------------------------------------------
*/

.iv-country-flag {
  flex-shrink: 0;

  width: 23px;
  height: 17px;

  border-radius: 2px;

  background-size: cover;
  background-position: center;

  box-shadow:
    0 0 0 1px rgb(15 23 42 / 6%);
}

/*
|--------------------------------------------------------------------------
| Selected Country
|--------------------------------------------------------------------------
*/

.iv-country-selected-name,
.iv-country-placeholder {
  flex: 1;
  min-width: 0;

  overflow: hidden;

  text-overflow: ellipsis;
  white-space: nowrap;
}

.iv-country-selected-name {
  font-weight: 500;
}

.iv-country-placeholder,
.iv-country-code,
.iv-country-chevron,
.iv-country-globe {
  color: #64748b;
}

.iv-country-code {
  font-size: 12px;
  font-weight: 500;
}

.iv-country-chevron {
  flex-shrink: 0;

  transition:
    transform 150ms ease;
}

.iv-country-chevron.rotated {
  transform: rotate(180deg);
}

/*
|--------------------------------------------------------------------------
| Dropdown
|--------------------------------------------------------------------------
*/

.iv-country-dropdown {
  position: absolute;

  top: calc(100% + 6px);
  left: 0;
  right: 0;

  z-index: 100;

  overflow: hidden;

  background: #ffffff;

  border: 1px solid #e2e8f0;
  border-radius: 10px;

  box-shadow:
    0 12px 30px rgb(15 23 42 / 12%);
}

/*
|--------------------------------------------------------------------------
| Country Search
|--------------------------------------------------------------------------
*/

.iv-country-search {
  display: flex;
  align-items: center;
  gap: 9px;

  padding: 12px;

  border-bottom: 1px solid #e2e8f0;

  color: #64748b;
}

.iv-country-search:focus-within {
  box-shadow:
    inset 0 -2px 0 #2563eb;
}

.iv-country-search input {
  width: 100%;
  min-width: 0;

  padding: 0;

  border: 0;
  outline: none;

  background: transparent;

  font: inherit;
  font-size: 13px;

  color: #0f172a;
}

.iv-country-search input::placeholder {
  color: #94a3b8;
}

/*
|--------------------------------------------------------------------------
| Country Options
|--------------------------------------------------------------------------
*/

.iv-country-options {
  max-height: 280px;

  overflow-y: auto;
  overscroll-behavior: contain;

  padding: 5px;

  scrollbar-width: thin;
  scrollbar-color: #cbd5e1 transparent;
}

.iv-country-option {
  display: flex;
  align-items: center;
  gap: 10px;

  padding: 10px;

  border-radius: 6px;

  cursor: pointer;

  transition:
    background 120ms ease;
}

.iv-country-option.is-active {
  background: #f1f5f9;
}

.iv-country-option.is-selected {
  background: #eff6ff;
}

.iv-country-option.is-selected.is-active {
  background: #dbeafe;
}

.iv-country-option-content {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 3px;

  min-width: 0;
}

.iv-country-option-name {
  font-size: 13px;
  font-weight: 500;
  color: #0f172a;
}

.iv-country-option-code {
  font-size: 11px;
  color: #64748b;
}

.iv-country-dial-code {
  flex-shrink: 0;

  font-size: 12px;
  font-weight: 500;
  color: #64748b;
}

.iv-country-check {
  flex-shrink: 0;
  color: #2563eb;
}

/*
|--------------------------------------------------------------------------
| Empty Results
|--------------------------------------------------------------------------
*/

.iv-country-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;

  padding: 24px 12px;

  color: #64748b;

  font-size: 13px;
  text-align: center;
}

/*
|--------------------------------------------------------------------------
| Dropdown Footer
|--------------------------------------------------------------------------
*/

.iv-country-footer {
  padding: 10px 12px;

  border-top: 1px solid #e2e8f0;

  font-size: 11px;
  font-weight: 500;

  color: #64748b;
  background: #f8fafc;
}

/*
|--------------------------------------------------------------------------
| Validation
|--------------------------------------------------------------------------
*/

.iv-country-error {
  margin: 6px 0 0;

  font-size: 12px;
  font-weight: 500;

  color: #dc2626;
}
</style>