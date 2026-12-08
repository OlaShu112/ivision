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

import MerchantForm from '@/components/admin/marketplace-management/MerchantForm.vue'

import CountrySelect from '@/components/shared/international/CountrySelect.vue'

import PhoneCodeSelect from '@/components/shared/international/PhoneCodeSelect.vue'

import InternationalPhoneInput from '@/components/shared/international/InternationalPhoneInput.vue'

describe('IVISION MerchantForm Component', () => {

  let wrapper

  const profile = {
    legal_business_name: 'Example Merchant Limited',
    business_registration_number: '12345678',
    business_email: 'merchant@example.test',
    country_code: 'GB',
    business_phone: '+447400123456',
  }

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
    wrapper = mount(MerchantForm, {
      attachTo: document.body,

      props: {
        profile: { ...profile },
        errors: {},
        submitting: false,
        ...props,
      },
    })

    return wrapper
  }

  function telephoneComponent() {
    return wrapper.getComponent(
      InternationalPhoneInput
    )
  }

  function legalCountryComponent() {
    return wrapper
      .findAllComponents(CountrySelect)
      .find(component =>
        component.props('referenceType') === 'legal'
      )
  }

  function telephoneInput() {
    return wrapper.get('input[type="tel"]')
  }

  async function enterTelephone(value) {
    await telephoneInput().setValue(value)
  }

  async function selectCountry(component, name) {
    await component
      .get('.iv-country-trigger')
      .trigger('click')

    await component
      .get('input[role="combobox"]')
      .setValue(name)

    const option = component
      .findAll('[role="option"]')
      .find(item => item.text().includes(name))

    expect(option).toBeDefined()

    await option.trigger('click')

    await nextTick()
  }

  async function submitForm() {
    await wrapper.get('form').trigger('submit')

    await nextTick()
  }

  function submittedPayload() {
    return wrapper
      .emitted('submit')
      ?.at(-1)?.[0]
  }

  it('renders the merchant profile form', () => {
    render()

    expect(wrapper.find('form').exists()).toBe(true)
  })

  it('renders the legal country selector', () => {
    render()

    expect(
      legalCountryComponent()
    ).toBeDefined()
  })

  it('renders the international telephone input', () => {
    render()

    expect(
      telephoneComponent().exists()
    ).toBe(true)
  })

  it('loads the existing legal country', () => {
    render()

    expect(
      legalCountryComponent().props('modelValue')
    ).toBe('GB')
  })

  it('loads the existing telephone number', () => {
    render()

    expect(
      telephoneInput().element.value
    ).toBe('07400 123456')
  })

  it('submits the existing valid merchant profile', async () => {
    render()

    await submitForm()

    expect(
      submittedPayload()
    ).toEqual(profile)
  })

  it('submits the legal country as an ISO country code', async () => {
    render()

    await selectCountry(
      legalCountryComponent(),
      'Nigeria'
    )

    await submitForm()

    expect(
      submittedPayload()?.country_code
    ).toBe('NG')
  })

  it('submits the telephone number in E.164 format', async () => {
    render()

    await enterTelephone('07400123456')

    await submitForm()

    expect(
      submittedPayload()?.business_phone
    ).toBe('+447400123456')
  })

  it('supports different legal and telephone countries', async () => {
    render()

    await enterTelephone('+2348012345678')

    await submitForm()

    expect(
      submittedPayload()
    ).toMatchObject({
      country_code: 'GB',
      business_phone: '+2348012345678',
    })
  })

  it('preserves an existing telephone when legal country changes', async () => {
    render()

    await selectCountry(
      legalCountryComponent(),
      'Nigeria'
    )

    await submitForm()

    expect(
      submittedPayload()
    ).toMatchObject({
      country_code: 'NG',
      business_phone: '+447400123456',
    })
  })

  it('rejects a missing legal country', async () => {
    render({
      profile: {
        ...profile,
        country_code: '',
      },
    })

    await submitForm()

    expect(
      wrapper.emitted('submit')
    ).toBeUndefined()

    expect(wrapper.text()).toContain(
      'Please select a valid country of business registration.'
    )
  })

  it('rejects an invalid legal country', async () => {
    render({
      profile: {
        ...profile,
        country_code: 'ZZ',
      },
    })

    await submitForm()

    expect(
      wrapper.emitted('submit')
    ).toBeUndefined()
  })

  it('rejects an invalid telephone number', async () => {
    render()

    await enterTelephone('123')

    await submitForm()

    expect(
      wrapper.emitted('submit')
    ).toBeUndefined()
  })

  it('preserves invalid legacy telephone information', async () => {
    render({
      profile: {
        ...profile,
        business_phone: '0773456782',
      },
    })

    expect(
      telephoneInput().element.value
    ).toBe('0773456782')

    await submitForm()

    expect(
      wrapper.emitted('submit')
    ).toBeUndefined()
  })

  it('allows an empty optional telephone number', async () => {
    render({
      profile: {
        ...profile,
        business_phone: null,
      },
    })

    await submitForm()

    expect(
      submittedPayload()
    ).toMatchObject({
      country_code: 'GB',
      business_phone: null,
    })
  })

  it('allows an existing telephone number to be cleared', async () => {
    render()

    await enterTelephone('')

    await submitForm()

    expect(
      submittedPayload()?.business_phone
    ).toBeNull()
  })

  it('blocks submission when telephone region does not match', async () => {
    render()

    const selector = wrapper.getComponent(
      PhoneCodeSelect
    )

    await selectCountry(
      selector,
      'Nigeria'
    )

    expect(
      telephoneInput().element.value
    ).toBe('+447400123456')

    await submitForm()

    expect(
      wrapper.emitted('submit')
    ).toBeUndefined()

    expect(wrapper.text()).toContain(
      'Telephone number does not match the selected dialling region.'
    )
  })

  it('allows submission after correcting a telephone mismatch', async () => {
    render()

    await selectCountry(
      wrapper.getComponent(PhoneCodeSelect),
      'Nigeria'
    )

    await enterTelephone('08012345678')

    await submitForm()

    expect(
      submittedPayload()
    ).toMatchObject({
      country_code: 'GB',
      business_phone: '+2348012345678',
    })
  })

  it('supports legal countries without telephone regions', async () => {
    render({
      profile: {
        ...profile,
        country_code: 'AQ',
        business_phone: null,
      },
    })

    await submitForm()

    expect(
      submittedPayload()
    ).toMatchObject({
      country_code: 'AQ',
      business_phone: null,
    })
  })

  it('does not submit protected merchant attributes', async () => {
    render({
      profile: {
        ...profile,
        id: 1,
        user_id: 3,
        status: 'active',
        verification_status: 'verified',
        verified_by: 1,
        status_version: 5,
      },
    })

    await submitForm()

    const payload = submittedPayload()

    expect(payload).toBeDefined()

    expect(
      Object.keys(payload).sort()
    ).toEqual(
      Object.keys(profile).sort()
    )
  })

  it('displays backend country validation errors', () => {
    render({
      errors: {
        country_code: [
          'The selected country is invalid.',
        ],
      },
    })

    expect(wrapper.text()).toContain(
      'The selected country is invalid.'
    )
  })

  it('displays backend telephone validation errors', () => {
    render({
      errors: {
        business_phone: [
          'The business telephone is invalid.',
        ],
      },
    })

    expect(wrapper.text()).toContain(
      'The business telephone is invalid.'
    )
  })

  it('disables international fields during submission', () => {
    render({
      submitting: true,
    })

    expect(
      legalCountryComponent().props('disabled')
    ).toBe(true)

    expect(
      telephoneComponent().props('disabled')
    ).toBe(true)
  })

  it('prevents duplicate submission while submitting', async () => {
    render({
      submitting: true,
    })

    await submitForm()

    expect(
      wrapper.emitted('submit')
    ).toBeUndefined()
  })

})
