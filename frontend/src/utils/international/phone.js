import {
  parsePhoneNumberFromString,
  AsYouType,
} from 'libphonenumber-js/max'

import {
  isValidCountryCode,
} from './countries.js'

/*
|--------------------------------------------------------------------------
| IVISION International Telephone Utilities
|--------------------------------------------------------------------------
*/

function normalizeCountry(country) {
  const code = String(country ?? '')
    .trim()
    .toUpperCase()

  return isValidCountryCode(code)
    ? code
    : undefined
}

/*
|--------------------------------------------------------------------------
| Parse International Telephone
|--------------------------------------------------------------------------
*/

export function parsePhone(value, country = null) {
  const input = String(value ?? '').trim()

  if (!input) {
    return null
  }

  try {
    return parsePhoneNumberFromString(
      input,
      {
        defaultCountry: normalizeCountry(country),
        extract: false,
      }
    ) ?? null
  } catch {
    return null
  }
}

/*
|--------------------------------------------------------------------------
| Validate Telephone Number
|--------------------------------------------------------------------------
*/

export function isValidPhone(value, country = null) {
  return parsePhone(value, country)?.isValid() ?? false
}

/*
|--------------------------------------------------------------------------
| Check Possible Telephone Number
|--------------------------------------------------------------------------
*/

export function isPossiblePhone(value, country = null) {
  return parsePhone(value, country)?.isPossible() ?? false
}

/*
|--------------------------------------------------------------------------
| Normalize to E.164
|--------------------------------------------------------------------------
*/

export function normalizePhone(value, country = null) {
  const phone = parsePhone(value, country)

  if (!phone || !phone.isValid()) {
    return null
  }

  return phone.number
}

/*
|--------------------------------------------------------------------------
| International Display Format
|--------------------------------------------------------------------------
*/

export function formatInternationalPhone(
  value,
  country = null
) {
  const phone = parsePhone(value, country)

  return phone
    ? phone.formatInternational()
    : String(value ?? '')
}

/*
|--------------------------------------------------------------------------
| National Display Format
|--------------------------------------------------------------------------
*/

export function formatNationalPhone(
  value,
  country = null
) {
  const phone = parsePhone(value, country)

  return phone
    ? phone.formatNational()
    : String(value ?? '')
}

/*
|--------------------------------------------------------------------------
| Format Telephone While Typing
|--------------------------------------------------------------------------
*/

export function formatPhoneAsYouType(
  value,
  country = null
) {
  const formatter = new AsYouType(
    normalizeCountry(country)
  )

  return formatter.input(
    String(value ?? '')
  )
}

/*
|--------------------------------------------------------------------------
| Detect Telephone Country
|--------------------------------------------------------------------------
*/

export function detectPhoneCountry(value) {
  return parsePhone(value)?.country ?? null
}

/*
|--------------------------------------------------------------------------
| Telephone Details
|--------------------------------------------------------------------------
*/

export function getPhoneDetails(
  value,
  country = null
) {
  const phone = parsePhone(value, country)

  if (!phone) {
    return null
  }

  return {
    country: phone.country ?? null,

    dialCode: `+${phone.countryCallingCode}`,

    nationalNumber: phone.nationalNumber,

    e164: phone.number,

    international: phone.formatInternational(),

    national: phone.formatNational(),

    valid: phone.isValid(),

    possible: phone.isPossible(),

    type: phone.getType() ?? null,
  }
}