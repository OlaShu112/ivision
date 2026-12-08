import {
  describe,
  it,
  expect,
  beforeEach,
  afterEach,
  vi,
} from 'vitest'

import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'

import InternationalPhoneInput from '@/components/shared/international/InternationalPhoneInput.vue'

import PhoneCodeSelect from '@/components/shared/international/PhoneCodeSelect.vue'

describe('IVISION InternationalPhoneInput Component', () => {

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
    wrapper = mount(InternationalPhoneInput, {
      attachTo: document.body,

      props: {
        modelValue: '',
        ...props,
      },
    })

    return wrapper
  }

  function telephoneInput() {
    return wrapper.get('input[type="tel"]')
  }

  function selectedCountry() {
    return wrapper
      .getComponent(PhoneCodeSelect)
      .props('modelValue')
  }

  async function enterNumber(value) {
    await telephoneInput().setValue(value)
  }

  async function selectCountry(name) {
    await wrapper
      .get('.iv-country-trigger')
      .trigger('click')

    await wrapper
      .get('input[role="combobox"]')
      .setValue(name)

    const option = wrapper
      .findAll('[role="option"]')
      .find(item => item.text().includes(name))

    expect(option).toBeDefined()

    await option.trigger('click')
  }

  function latestValue() {
    return wrapper
      .emitted('update:modelValue')
      ?.at(-1)?.[0]
  }

  it('renders the telephone input', () => {
    render()

    expect(telephoneInput().exists()).toBe(true)
  })

  it('renders the shared dialling code selector', () => {
    render()

    expect(
      wrapper.findComponent(PhoneCodeSelect).exists()
    ).toBe(true)
  })

  it('displays the configured label', () => {
    render({
      label: 'Business Telephone',
    })

    expect(wrapper.text()).toContain(
      'Business Telephone'
    )
  })

  it('displays the configured placeholder', () => {
    render({
      placeholder: 'Enter business telephone',
    })

    expect(
      telephoneInput().attributes('placeholder')
    ).toBe('Enter business telephone')
  })

  it('defaults to the United Kingdom region', () => {
    render({
      defaultCountry: 'GB',
    })

    expect(selectedCountry()).toBe('GB')
    expect(wrapper.text()).toContain('+44')
  })

  it('defaults to the Nigerian region', () => {
    render({
      defaultCountry: 'NG',
    })

    expect(selectedCountry()).toBe('NG')
    expect(wrapper.text()).toContain('+234')
  })

  it('does not assign an unsupported telephone region', () => {
    render({
      defaultCountry: 'AQ',
    })

    expect(selectedCountry()).toBe('')
  })

  it('updates the automatic region when the default changes', async () => {
    render({
      defaultCountry: 'GB',
    })

    await wrapper.setProps({
      defaultCountry: 'NG',
    })

    expect(selectedCountry()).toBe('NG')
  })

  it('normalises a UK national telephone number', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    expect(latestValue()).toBe('+447400123456')

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+447400123456')
  })

  it('normalises a Nigerian national telephone number', async () => {
    render({
      defaultCountry: 'NG',
    })

    await enterNumber('08012345678')

    expect(latestValue()).toBe('+2348012345678')
  })

  it('detects an international UK telephone number', async () => {
    render()

    await enterNumber('+447400123456')

    expect(selectedCountry()).toBe('GB')
    expect(latestValue()).toBe('+447400123456')
  })

  it('detects an international Nigerian telephone number', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('+2348012345678')

    expect(selectedCountry()).toBe('NG')
    expect(latestValue()).toBe('+2348012345678')
  })

  it('loads an existing international telephone number', () => {
    render({
      modelValue: '+447400123456',
    })

    expect(selectedCountry()).toBe('GB')

    expect(
      telephoneInput().element.value
    ).toBe('07400 123456')
  })

  it('formats a valid telephone number on blur', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    await telephoneInput().trigger('blur')

    expect(
      telephoneInput().element.value
    ).toBe('07400 123456')
  })

  it('preserves invalid legacy telephone numbers', () => {
    render({
      modelValue: '0773456782',
      defaultCountry: 'GB',
    })

    expect(
      telephoneInput().element.value
    ).toBe('0773456782')

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()
  })

  it('rejects invalid telephone numbers', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('123')

    expect(wrapper.vm.validate()).toBe(false)

    await nextTick()

    expect(wrapper.text()).toContain(
      'Please enter a valid telephone number.'
    )
  })

  it('allows an empty optional telephone number', () => {
    render({
      required: false,
    })

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()
  })

  it('rejects an empty required telephone number', async () => {
    render({
      required: true,
    })

    expect(wrapper.vm.validate()).toBe(false)

    await nextTick()

    expect(wrapper.text()).toContain(
      'Telephone number is required.'
    )
  })

  it('requires a dialling code for national input', async () => {
    render()

    await enterNumber('07400123456')

    expect(wrapper.vm.validate()).toBe(false)

    await nextTick()

    expect(wrapper.text()).toContain(
      'Please select a telephone dialling code.'
    )
  })

  it('allows independent telephone country selection', async () => {
    render({
      defaultCountry: 'GB',
    })

    await selectCountry('Nigeria')

    expect(selectedCountry()).toBe('NG')

    expect(
      wrapper.props('defaultCountry')
    ).toBe('GB')
  })

  it('preserves a manually selected telephone region', async () => {
    render({
      defaultCountry: 'GB',
    })

    await selectCountry('Nigeria')

    await wrapper.setProps({
      defaultCountry: 'GH',
    })

    expect(selectedCountry()).toBe('NG')
  })

  it('preserves a valid number when its dialling region changes', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    await selectCountry('Nigeria')

    expect(selectedCountry()).toBe('NG')

    expect(
      telephoneInput().element.value
    ).toBe('+447400123456')

    expect(latestValue()).toBe('+447400123456')
  })

  it('rejects a telephone and dialling region mismatch', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    await selectCountry('Nigeria')

    expect(wrapper.vm.validate()).toBe(false)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()

    await nextTick()

    expect(wrapper.text()).toContain(
      'Telephone number does not match the selected dialling region.'
    )
  })

  it('restores validation when the correct region is selected', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    await selectCountry('Nigeria')

    expect(wrapper.vm.validate()).toBe(false)

    await selectCountry('United Kingdom')

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+447400123456')
  })

  it('detects mismatched regions sharing the same dialling code', async () => {
    render({
      defaultCountry: 'US',
    })

    await enterNumber('2025550123')

    await selectCountry('Canada')

    expect(selectedCountry()).toBe('CA')

    expect(wrapper.vm.validate()).toBe(false)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()
  })

  it('allows correction after a telephone region mismatch', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    await selectCountry('Nigeria')

    await enterNumber('08012345678')

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+2348012345678')
  })

  it('rejects telephone extensions', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('+447400123456 ext. 123')

    expect(wrapper.vm.validate()).toBe(false)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()

    await nextTick()

    expect(wrapper.text()).toContain(
      'Telephone extensions are not supported.'
    )
  })

  it('emits structured telephone information', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    expect(
      wrapper.emitted('change').at(-1)[0]
    ).toMatchObject({
      country: 'GB',
      dialCode: '+44',
      e164: '+447400123456',
      valid: true,
      empty: false,
    })
  })

  it('emits structured validation information', async () => {
    render({
      defaultCountry: 'GB',
    })

    await enterNumber('07400123456')

    wrapper.vm.validate()

    expect(
      wrapper.emitted('validation').at(-1)[0]
    ).toMatchObject({
      valid: true,
      error: null,
      value: '+447400123456',
      country: 'GB',
      dialCode: '+44',
      empty: false,
    })
  })

  it('supports clearing an optional telephone number', async () => {
    render({
      defaultCountry: 'GB',
      modelValue: '+447400123456',
    })

    await enterNumber('')

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()

    expect(latestValue()).toBe('')
  })

  it('disables the telephone input and dialling selector', () => {
    render({
      disabled: true,
    })

    expect(
      telephoneInput().element.disabled
    ).toBe(true)

    expect(
      wrapper.getComponent(PhoneCodeSelect)
        .props('disabled')
    ).toBe(true)
  })

  it('displays backend validation errors', () => {
    render({
      error: 'The business telephone is invalid.',
    })

    expect(wrapper.text()).toContain(
      'The business telephone is invalid.'
    )
  })

})

describe('IVISION Automatic Telephone Region Reset', () => {

  let wrapper

  afterEach(() => {
    wrapper?.unmount()
    document.body.innerHTML = ''
  })

  function render(props = {}) {
    wrapper = mount(InternationalPhoneInput, {
      attachTo: document.body,
      props: {
        modelValue: '',
        defaultCountry: 'GB',
        ...props,
      },
    })

    return wrapper
  }

  function selectedCountry() {
    return wrapper
      .getComponent(PhoneCodeSelect)
      .props('modelValue')
  }

  it('clears an automatic region when the legal country has no telephone region', async () => {
    render()

    expect(selectedCountry()).toBe('GB')

    await wrapper.setProps({
      defaultCountry: 'AQ',
    })

    expect(selectedCountry()).toBe('')
  })

  it('restores an automatic region when a supported country is selected', async () => {
    render({
      defaultCountry: 'AQ',
    })

    expect(selectedCountry()).toBe('')

    await wrapper.setProps({
      defaultCountry: 'NG',
    })

    expect(selectedCountry()).toBe('NG')
  })

  it('clears an automatic region when the legal country is removed', async () => {
    render()

    await wrapper.setProps({
      defaultCountry: '',
    })

    expect(selectedCountry()).toBe('')
  })

  it('preserves an existing valid telephone when the legal country has no telephone region', async () => {
    render({
      modelValue: '+447400123456',
    })

    await wrapper.setProps({
      defaultCountry: 'AQ',
    })

    expect(selectedCountry()).toBe('GB')

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+447400123456')
  })

  it('preserves a manually selected telephone region when the legal country has no telephone region', async () => {
    render()

    wrapper
      .getComponent(PhoneCodeSelect)
      .vm.$emit('update:modelValue', 'NG')

    await nextTick()

    await wrapper.setProps({
      defaultCountry: 'AQ',
    })

    expect(selectedCountry()).toBe('NG')
  })

})

describe('IVISION Non-Geographic Telephone Support', () => {

  let wrapper

  afterEach(() => {
    wrapper?.unmount()
    document.body.innerHTML = ''
  })

  function render(props = {}) {
    wrapper = mount(InternationalPhoneInput, {
      attachTo: document.body,
      props: {
        modelValue: '',
        defaultCountry: 'GB',
        ...props,
      },
    })

    return wrapper
  }

  function selectedCountry() {
    return wrapper
      .getComponent(PhoneCodeSelect)
      .props('modelValue')
  }

  async function enterNumber(value) {
    await wrapper
      .get('input[type="tel"]')
      .setValue(value)
  }

  it('accepts an international freephone number', async () => {
    render()

    await enterNumber('+80012345678')

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+80012345678')
  })

  it('accepts an international shared-cost number', async () => {
    render()

    await enterNumber('+80812345678')

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+80812345678')
  })

  it('does not assign a country to a non-geographic number', async () => {
    render()

    await enterNumber('+80012345678')

    expect(selectedCountry()).toBe('')
  })

  it('loads an existing non-geographic telephone number', () => {
    render({
      modelValue: '+80012345678',
    })

    expect(selectedCountry()).toBe('')

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+80012345678')
  })

  it('preserves non-geographic numbers when legal country changes', async () => {
    render({
      modelValue: '+80012345678',
    })

    await wrapper.setProps({
      defaultCountry: 'NG',
    })

    expect(selectedCountry()).toBe('')

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+80012345678')
  })

  it('emits the correct non-geographic calling code', async () => {
    render()

    await enterNumber('+80012345678')

    expect(
      wrapper.emitted('change').at(-1)[0]
    ).toMatchObject({
      country: null,
      dialCode: '+800',
      e164: '+80012345678',
      valid: true,
      empty: false,
    })
  })

  it('rejects incomplete non-geographic numbers', async () => {
    render()

    await enterNumber('+800123')

    expect(wrapper.vm.validate()).toBe(false)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()
  })

  it('detects a geographic country after replacing a non-geographic number', async () => {
    render()

    await enterNumber('+80012345678')

    await enterNumber('+2348012345678')

    expect(selectedCountry()).toBe('NG')

    expect(wrapper.vm.validate()).toBe(true)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBe('+2348012345678')
  })

  it('retains mismatch protection for manually selected regions', async () => {
    render({
      modelValue: '+80012345678',
    })

    wrapper
      .getComponent(PhoneCodeSelect)
      .vm.$emit('update:modelValue', 'GB')

    await nextTick()

    expect(wrapper.vm.validate()).toBe(false)

    expect(
      wrapper.vm.getNormalizedValue()
    ).toBeNull()
  })

})
