import {
  describe,
  it,
  expect,
  beforeEach,
  afterEach,
  vi,
} from 'vitest'

import { mount } from '@vue/test-utils'

import CountrySelect from '@/components/shared/international/CountrySelect.vue'

describe('IVISION CountrySelect Component', () => {

  let wrapper

  beforeEach(() => {
    vi.stubGlobal(
      'ResizeObserver',
      class {
        observe() {}
        unobserve() {}
        disconnect() {}
      }
    )

    if (!Element.prototype.scrollIntoView) {
      Element.prototype.scrollIntoView = vi.fn()
    }
  })

  afterEach(() => {
    wrapper?.unmount()

    vi.unstubAllGlobals()

    document.body.innerHTML = ''
  })

  function render(props = {}) {
    wrapper = mount(CountrySelect, {
      attachTo: document.body,

      props: {
        modelValue: '',
        ...props,
      },
    })

    return wrapper
  }

  async function openDropdown() {
    await wrapper
      .get('.iv-country-trigger')
      .trigger('click')
  }

  async function searchCountry(value) {
    await wrapper
      .get('input[role="combobox"]')
      .setValue(value)
  }

  it('renders the country selector', () => {
    render()

    expect(
      wrapper.find('.iv-country-trigger').exists()
    ).toBe(true)
  })

  it('displays the configured label', () => {
    render({
      label: 'Country of Business Registration',
    })

    expect(wrapper.text()).toContain(
      'Country of Business Registration'
    )
  })

  it('displays the configured placeholder', () => {
    render({
      placeholder: 'Select business country',
    })

    expect(wrapper.text()).toContain(
      'Select business country'
    )
  })

  it('displays the selected United Kingdom country', () => {
    render({
      modelValue: 'GB',
    })

    expect(wrapper.text()).toContain(
      'United Kingdom'
    )
  })

  it('displays the selected Nigerian country', () => {
    render({
      modelValue: 'NG',
    })

    expect(wrapper.text()).toContain(
      'Nigeria'
    )
  })

  it('opens the searchable dropdown', async () => {
    render()

    await openDropdown()

    expect(
      wrapper.find('[role="listbox"]').exists()
    ).toBe(true)

    expect(
      wrapper.get('.iv-country-trigger')
        .attributes('aria-expanded')
    ).toBe('true')
  })

  it('displays all 249 legal country references', async () => {
    render()

    await openDropdown()

    expect(
      wrapper.findAll('[role="option"]')
    ).toHaveLength(249)
  })

  it('searches legal countries by name', async () => {
    render()

    await openDropdown()

    await searchCountry('Nigeria')

    const options = wrapper.findAll(
      '[role="option"]'
    )

    expect(options).toHaveLength(1)

    expect(options[0].text()).toContain('Nigeria')
  })

  it('emits the selected ISO country code', async () => {
    render()

    await openDropdown()

    await searchCountry('Nigeria')

    await wrapper
      .get('[role="option"]')
      .trigger('click')

    expect(
      wrapper.emitted('update:modelValue')
    ).toEqual([['NG']])
  })

  it('emits structured country information', async () => {
    render()

    await openDropdown()

    await searchCountry('Nigeria')

    await wrapper
      .get('[role="option"]')
      .trigger('click')

    expect(
      wrapper.emitted('change')[0][0]
    ).toMatchObject({
      code: 'NG',
      name: 'Nigeria',
      dialCode: '+234',
    })
  })

  it('supports legal countries without dialling codes', async () => {
    render()

    await openDropdown()

    await searchCountry('Antarctica')

    const option = wrapper
      .findAll('[role="option"]')
      .find(item =>
        item.text().includes('Antarctica')
      )

    expect(option).toBeDefined()

    await option.trigger('click')

    expect(
      wrapper.emitted('update:modelValue')
    ).toEqual([['AQ']])
  })

  it('supports telephone-only reference mode', async () => {
    render({
      referenceType: 'telephone',
    })

    await openDropdown()

    expect(
      wrapper.findAll('[role="option"]')
    ).toHaveLength(245)
  })

  it('supports telephone-only regions', async () => {
    render({
      referenceType: 'telephone',
    })

    await openDropdown()

    await searchCountry('Kosovo')

    expect(
      wrapper.get('[role="option"]').text()
    ).toContain('Kosovo')
  })

  it('displays the dialling code when enabled', () => {
    render({
      modelValue: 'GB',
      showDialCode: true,
    })

    expect(wrapper.text()).toContain('+44')
  })

  it('supports compact telephone display', () => {
    render({
      modelValue: 'GB',
      compact: true,
      referenceType: 'telephone',
    })

    expect(wrapper.text()).toContain('+44')

    expect(
      wrapper.find('.iv-country-selected-name').exists()
    ).toBe(false)
  })

  it('prevents opening when disabled', async () => {
    render({
      disabled: true,
    })

    expect(
      wrapper.get('.iv-country-trigger')
        .attributes('disabled')
    ).toBeDefined()

    await openDropdown()

    expect(
      wrapper.find('[role="listbox"]').exists()
    ).toBe(false)
  })

  it('displays validation errors', () => {
    render({
      error: 'Please select a valid country.',
    })

    expect(wrapper.text()).toContain(
      'Please select a valid country.'
    )
  })

  it('closes the dropdown after selecting a country', async () => {
    render()

    await openDropdown()

    await searchCountry('Nigeria')

    await wrapper
      .get('[role="option"]')
      .trigger('click')

    expect(
      wrapper.find('[role="listbox"]').exists()
    ).toBe(false)
  })

  it('closes the dropdown when Escape is pressed', async () => {
    render()

    await openDropdown()

    await wrapper
      .get('input[role="combobox"]')
      .trigger('keydown', {
        key: 'Escape',
      })

    expect(
      wrapper.find('[role="listbox"]').exists()
    ).toBe(false)
  })

  it('supports country selection using the keyboard', async () => {
    render()

    await openDropdown()

    await searchCountry('Nigeria')

    await wrapper
      .get('input[role="combobox"]')
      .trigger('keydown', {
        key: 'Enter',
      })

    expect(
      wrapper.emitted('update:modelValue')
    ).toEqual([['NG']])
  })

})
