import {
  describe,
  it,
  expect,
} from 'vitest'

import {
  parsePhone,
  isValidPhone,
  isPossiblePhone,
  normalizePhone,
  formatInternationalPhone,
  formatNationalPhone,
  formatPhoneAsYouType,
  detectPhoneCountry,
  getPhoneDetails,
} from '@/utils/international/phone.js'

describe('IVISION International Telephone Utilities', () => {

  it('validates a UK telephone number', () => {
    expect(
      isValidPhone('07400123456', 'GB')
    ).toBe(true)
  })

  it('normalises a UK national telephone number', () => {
    expect(
      normalizePhone('07400123456', 'GB')
    ).toBe('+447400123456')
  })

  it('preserves an existing E.164 telephone number', () => {
    expect(
      normalizePhone('+447400123456')
    ).toBe('+447400123456')
  })

  it('normalises formatted international numbers', () => {
    expect(
      normalizePhone('+44 7400 123456')
    ).toBe('+447400123456')
  })

  it('validates a Nigerian telephone number', () => {
    expect(
      isValidPhone('08012345678', 'NG')
    ).toBe(true)
  })

  it('normalises a Nigerian national number', () => {
    expect(
      normalizePhone('08012345678', 'NG')
    ).toBe('+2348012345678')
  })

  it('normalises a United States telephone number', () => {
    expect(
      normalizePhone('2025550123', 'US')
    ).toBe('+12025550123')
  })

  it('rejects incomplete telephone numbers', () => {
    expect(isValidPhone('+44123')).toBe(false)

    expect(normalizePhone('+44123')).toBeNull()
  })

  it('rejects alphabetic telephone input', () => {
    expect(isValidPhone('invalid-phone', 'GB')).toBe(false)
  })

  it('rejects empty telephone numbers', () => {
    expect(isValidPhone('')).toBe(false)

    expect(normalizePhone('')).toBeNull()
  })

  it('handles null telephone values', () => {
    expect(parsePhone(null)).toBeNull()
  })

  it('rejects national numbers without a telephone region', () => {
    expect(
      normalizePhone('07400123456')
    ).toBeNull()
  })

  it('normalises lowercase telephone region codes', () => {
    expect(
      normalizePhone('07400123456', 'gb')
    ).toBe('+447400123456')
  })

  it('detects the United Kingdom telephone region', () => {
    expect(
      detectPhoneCountry('+447400123456')
    ).toBe('GB')
  })

  it('detects the Nigerian telephone region', () => {
    expect(
      detectPhoneCountry('+2348012345678')
    ).toBe('NG')
  })

  it('formats an international UK telephone number', () => {
    expect(
      formatInternationalPhone('+447400123456')
    ).toBe('+44 7400 123456')
  })

  it('formats a national UK telephone number', () => {
    expect(
      formatNationalPhone('+447400123456')
    ).toBe('07400 123456')
  })

  it('formats telephone numbers as the user types', () => {
    expect(
      formatPhoneAsYouType('07400123456', 'GB')
    ).toBe('07400 123456')
  })

  it('recognises possible telephone numbers', () => {
    expect(
      isPossiblePhone('+447400123456')
    ).toBe(true)
  })

  it('distinguishes possible numbers from valid numbers', () => {
    expect(
      isPossiblePhone('+447700900123')
    ).toBe(true)

    expect(
      isValidPhone('+447700900123')
    ).toBe(false)
  })

  it('returns structured international telephone information', () => {
    const details = getPhoneDetails('+447400123456')

    expect(details).toMatchObject({
      country: 'GB',
      dialCode: '+44',
      nationalNumber: '7400123456',
      e164: '+447400123456',
      valid: true,
      possible: true,
    })
  })

  it('returns null details for empty telephone input', () => {
    expect(getPhoneDetails('')).toBeNull()
  })

})
