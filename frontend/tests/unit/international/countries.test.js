import {
  describe,
  it,
  expect,
} from 'vitest'

import {
  legalCountries,
  telephoneRegions,
  getLegalCountry,
  getTelephoneRegion,
  isValidLegalCountryCode,
  isValidTelephoneRegion,
  searchLegalCountries,
  searchTelephoneRegions,
} from '@/utils/international/countries.js'

describe('IVISION Legal Country Reference', () => {

  it('contains 249 legal countries', () => {
    expect(legalCountries).toHaveLength(249)
  })

  it('recognises the United Kingdom', () => {
    expect(isValidLegalCountryCode('GB')).toBe(true)
  })

  it('recognises Nigeria', () => {
    expect(isValidLegalCountryCode('NG')).toBe(true)
  })

  it('normalises lowercase country codes', () => {
    expect(isValidLegalCountryCode('gb')).toBe(true)
  })

  it('normalises surrounding whitespace', () => {
    expect(isValidLegalCountryCode(' GB ')).toBe(true)
  })

  it('rejects unknown country codes', () => {
    expect(isValidLegalCountryCode('ZZ')).toBe(false)
  })

  it('rejects empty country codes', () => {
    expect(isValidLegalCountryCode('')).toBe(false)
  })

  it('rejects null country codes', () => {
    expect(isValidLegalCountryCode(null)).toBe(false)
  })

  it('supports legal countries without telephone regions', () => {
    expect(isValidLegalCountryCode('AQ')).toBe(true)

    expect(getLegalCountry('AQ').dialCode).toBe('')
  })

  it('excludes telephone-only regions from legal countries', () => {
    expect(isValidLegalCountryCode('XK')).toBe(false)
  })

  it('searches legal countries by name', () => {
    expect(
      searchLegalCountries('Antarctica')
        .some(country => country.code === 'AQ')
    ).toBe(true)
  })

  it('searches legal countries by country code', () => {
    expect(
      searchLegalCountries('GB')
        .some(country => country.code === 'GB')
    ).toBe(true)
  })

  it('searches countries without case sensitivity', () => {
    expect(
      searchLegalCountries('nIGERIA')
        .some(country => country.code === 'NG')
    ).toBe(true)
  })

  it('returns all legal countries for an empty search', () => {
    expect(searchLegalCountries('')).toHaveLength(249)
  })

  it('returns no results for an unknown country', () => {
    expect(
      searchLegalCountries('unknown-country-123')
    ).toHaveLength(0)
  })

  it('contains unique legal country codes', () => {
    const codes = legalCountries.map(country => country.code)

    expect(new Set(codes).size).toBe(codes.length)
  })

  it('protects the legal country reference from mutation', () => {
    expect(Object.isFrozen(legalCountries)).toBe(true)

    expect(Object.isFrozen(getLegalCountry('GB'))).toBe(true)
  })

})

describe('IVISION Telephone Region Reference', () => {

  it('contains 245 telephone regions', () => {
    expect(telephoneRegions).toHaveLength(245)
  })

  it('returns the United Kingdom dialling code', () => {
    expect(getTelephoneRegion('GB').dialCode).toBe('+44')
  })

  it('returns the Nigerian dialling code', () => {
    expect(getTelephoneRegion('NG').dialCode).toBe('+234')
  })

  it('returns the Ghanaian dialling code', () => {
    expect(getTelephoneRegion('GH').dialCode).toBe('+233')
  })

  it('supports shared international dialling codes', () => {
    expect(getTelephoneRegion('US').dialCode).toBe('+1')

    expect(getTelephoneRegion('CA').dialCode).toBe('+1')
  })

  it('supports Kosovo as a telephone region', () => {
    expect(isValidTelephoneRegion('XK')).toBe(true)

    expect(getTelephoneRegion('XK').dialCode).toBe('+383')
  })

  it('supports Ascension Island as a telephone region', () => {
    expect(getTelephoneRegion('AC').dialCode).toBe('+247')
  })

  it('rejects Antarctica as a dedicated telephone region', () => {
    expect(isValidTelephoneRegion('AQ')).toBe(false)
  })

  it('rejects unknown telephone regions', () => {
    expect(isValidTelephoneRegion('ZZ')).toBe(false)
  })

  it('searches telephone regions by dialling code', () => {
    expect(
      searchTelephoneRegions('+44')
        .some(country => country.code === 'GB')
    ).toBe(true)
  })

  it('returns multiple regions sharing a dialling code', () => {
    const results = searchTelephoneRegions('+44')

    expect(
      results.some(country => country.code === 'GB')
    ).toBe(true)

    expect(
      results.some(country => country.code === 'JE')
    ).toBe(true)
  })

  it('returns all telephone regions for an empty search', () => {
    expect(searchTelephoneRegions('')).toHaveLength(245)
  })

  it('contains unique telephone region codes', () => {
    const codes = telephoneRegions.map(country => country.code)

    expect(new Set(codes).size).toBe(codes.length)
  })

})

describe('IVISION International Reference Separation', () => {

  it('contains 242 shared legal and telephone regions', () => {
    const shared = legalCountries.filter(country =>
      isValidTelephoneRegion(country.code)
    )

    expect(shared).toHaveLength(242)
  })

  it('contains seven legal-only regions', () => {
    const legalOnly = legalCountries.filter(country =>
      !isValidTelephoneRegion(country.code)
    )

    expect(legalOnly).toHaveLength(7)
  })

  it('contains three telephone-only regions', () => {
    const telephoneOnly = telephoneRegions.filter(country =>
      !isValidLegalCountryCode(country.code)
    )

    expect(
      telephoneOnly.map(country => country.code).sort()
    ).toEqual(['AC', 'TA', 'XK'])
  })

})
