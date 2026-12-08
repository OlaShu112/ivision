import legalCountryNames from './legal-countries.json' with { type: 'json' }

import {
  getCountries,
  getCountryCallingCode,
} from 'libphonenumber-js'

/*
|--------------------------------------------------------------------------
| IVISION International Country Reference
|--------------------------------------------------------------------------
*/

const countryNames = new Intl.DisplayNames(
  ['en-GB'],
  {
    type: 'region',
  }
)

export const countries = Object.freeze(
  getCountries()
    .map(code => Object.freeze({
      code,
      name: countryNames.of(code) || code,
      dialCode: `+${getCountryCallingCode(code)}`,
      flag: code.toLowerCase(),
    }))
    .sort((a, b) =>
      a.name.localeCompare(b.name, 'en-GB')
    )
)

/*
|--------------------------------------------------------------------------
| Country Lookup
|--------------------------------------------------------------------------
*/

export function getCountry(code) {
  const normalized = String(code ?? '')
    .trim()
    .toUpperCase()

  return countries.find(
    country => country.code === normalized
  ) ?? null
}

/*
|--------------------------------------------------------------------------
| Country Name
|--------------------------------------------------------------------------
*/

export function getCountryName(code) {
  return getCountry(code)?.name ?? ''
}

/*
|--------------------------------------------------------------------------
| International Dialling Code
|--------------------------------------------------------------------------
*/

export function getDialCode(code) {
  return getCountry(code)?.dialCode ?? ''
}

/*
|--------------------------------------------------------------------------
| Country Code Validation
|--------------------------------------------------------------------------
*/

export function isValidCountryCode(code) {
  return getCountry(code) !== null
}

/*
|--------------------------------------------------------------------------
| Search Countries
|--------------------------------------------------------------------------
*/

export function searchCountries(search = '') {
  const query = String(search)
    .trim()
    .toLowerCase()

  if (!query) {
    return countries
  }

  return countries.filter(country =>
    country.name.toLowerCase().includes(query) ||
    country.code.toLowerCase().includes(query) ||
    country.dialCode.includes(query)
  )
}

export default countries

/*
|--------------------------------------------------------------------------
| Telephone Region Reference
|--------------------------------------------------------------------------
*/

export const telephoneRegions = countries

export function getTelephoneRegion(code) {
  return getCountry(code)
}

export function isValidTelephoneRegion(code) {
  return getTelephoneRegion(code) !== null
}

export function searchTelephoneRegions(search = '') {
  return searchCountries(search)
}

/*
|--------------------------------------------------------------------------
| Legal Country Reference
|--------------------------------------------------------------------------
*/

export const legalCountries = Object.freeze(
  Object.entries(legalCountryNames)
    .map(([code, name]) => Object.freeze({
      code,
      name,
      dialCode: getDialCode(code),
      flag: code.toLowerCase(),
    }))
    .sort((a, b) =>
      a.name.localeCompare(b.name, 'en-GB')
    )
)

export function getLegalCountry(code) {
  const normalized = String(code ?? '')
    .trim()
    .toUpperCase()

  return legalCountries.find(
    country => country.code === normalized
  ) ?? null
}

export function isValidLegalCountryCode(code) {
  return getLegalCountry(code) !== null
}

export function searchLegalCountries(search = '') {
  const query = String(search)
    .trim()
    .toLowerCase()

  if (!query) return legalCountries

  return legalCountries.filter(country =>
    country.name.toLowerCase().includes(query) ||
    country.code.toLowerCase().includes(query) ||
    country.dialCode.includes(query)
  )
}
