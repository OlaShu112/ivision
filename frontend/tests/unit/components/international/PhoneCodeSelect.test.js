import {
  describe,
  it,
  expect,
  beforeEach,
  afterEach,
  vi,
} from 'vitest'

import { mount } from '@vue/test-utils'

import PhoneCodeSelect from '@/components/shared/international/PhoneCodeSelect.vue'

import CountrySelect from '@/components/shared/international/CountrySelect.vue'

describe('IVISION PhoneCodeSelect Component', () => {

  let wrapper

  beforeEach(() => {
    if (!Element.prototype.scrollIntoView) {
      Element.prototype.scrollIntoView = vi.fn()
    }
  })

  afterEach(() => {
    wrapper?.unmount()

    document.body.innerHTML = ''
  })

  function render(props = {}) {
    wrapper = mount(PhoneCodeSelect, {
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

  async function searchRegion(value) {
    await wrapper
      .get('input[role="combobox"]')
      .setValue(value)
  }

  async function selectRegion(name) {
    await openDropdown()

    await searchRegion(name)

    const option = wrapper
      .findAll('[role="option"]')
      .find(item => item.text().includes(name))

    expect(option).toBeDefined()

    await option.trigger('click')
  }

  it('renders the shared country selector', () => {
    render()

    expect(
      wrapper.findComponent(CountrySelect).exists()
    ).toBe(true)
  })

  it('uses telephone reference mode', () => {
    render()

    expect(
      wrapper.getComponent(CountrySelect)
        .props('referenceType')
    ).toBe('telephone')
  })

  it('uses compact dialling code presentation', () => {
    render()

    const selector =
      wrapper.getComponent(CountrySelect)

    expect(
      selector.props('compact')
    ).toBe(true)

    expect(
      selector.props('showDialCode')
    ).toBe(true)
  })

  it('displays the United Kingdom dialling code', () => {
    render({
      modelValue: 'GB',
    })

    expect(wrapper.text()).toContain('+44')
  })

  it('displays the Nigerian dialling code', () => {
    render({
      modelValue: 'NG',
    })

    expect(wrapper.text()).toContain('+234')
  })

  it('displays the Ghanaian dialling code', () => {
    render({
      modelValue: 'GH',
    })

    expect(wrapper.text()).toContain('+233')
  })

  it('displays the United States dialling code', () => {
    render({
      modelValue: 'US',
    })

    expect(wrapper.text()).toContain('+1')
  })

  it('provides all 245 telephone regions', async () => {
    render()

    await openDropdown()

    expect(
      wrapper.findAll('[role="option"]')
    ).toHaveLength(245)
  })

  it('searches telephone regions by dialling code', async () => {
    render()

    await openDropdown()

    await searchRegion('+234')

    const options =
      wrapper.findAll('[role="option"]')

    expect(
      options.some(option =>
        option.text().includes('Nigeria')
      )
    ).toBe(true)
  })

  it('supports regions sharing a dialling code', async () => {
    render()

    await openDropdown()

    await searchRegion('+1')

    const options =
      wrapper.findAll('[role="option"]')

    expect(
      options.some(option =>
        option.text().includes('Canada')
      )
    ).toBe(true)

    expect(
      options.some(option =>
        option.text().includes('United States')
      )
    ).toBe(true)
  })

  it('emits the selected telephone region', async () => {
    render()

    await selectRegion('Nigeria')

    expect(
      wrapper.emitted('update:modelValue')
    ).toEqual([['NG']])
  })

  it('emits structured dialling code information', async () => {
    render()

    await selectRegion('Nigeria')

    expect(
      wrapper.emitted('change')[0][0]
    ).toMatchObject({
      country: 'NG',
      name: 'Nigeria',
      dialCode: '+234',
      flag: 'ng',
    })
  })

  it('supports telephone-only regions', async () => {
    render()

    await selectRegion('Kosovo')

    expect(
      wrapper.emitted('update:modelValue')
    ).toEqual([['XK']])

    expect(
      wrapper.emitted('change')[0][0]
    ).toMatchObject({
      country: 'XK',
      dialCode: '+383',
    })
  })

  it('excludes legal-only countries', async () => {
    render()

    await openDropdown()

    await searchRegion('Antarctica')

    expect(
      wrapper.findAll('[role="option"]')
    ).toHaveLength(0)
  })

  it('updates when the selected region changes', async () => {
    render({
      modelValue: 'GB',
    })

    expect(wrapper.text()).toContain('+44')

    await wrapper.setProps({
      modelValue: 'NG',
    })

    expect(wrapper.text()).toContain('+234')
  })

  it('prevents interaction when disabled', async () => {
    render({
      disabled: true,
    })

    await openDropdown()

    expect(
      wrapper.find('[role="listbox"]').exists()
    ).toBe(false)
  })

  it('forwards the required property', () => {
    render({
      required: true,
    })

    expect(
      wrapper.getComponent(CountrySelect)
        .props('required')
    ).toBe(true)
  })

  it('displays validation errors', () => {
    render({
      error: 'Please select a dialling code.',
    })

    expect(wrapper.text()).toContain(
      'Please select a dialling code.'
    )
  })

})
