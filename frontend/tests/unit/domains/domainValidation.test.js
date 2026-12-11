import { describe, it, expect } from 'vitest'

import {
  normaliseDomain,
  isValidDomainSearch,
} from '@/modules/domains/utils/domainValidation'

describe('IVISION domain validation', () => {
  it('normalises domain names', () => {
    expect(normaliseDomain(' FancyMadel.COM '))
      .toBe('fancymadel.com')
  })

  it('accepts a business name', () => {
    expect(isValidDomainSearch('fancymadel'))
      .toBe(true)
  })

  it('accepts a complete domain', () => {
    expect(isValidDomainSearch('fancymadel.com'))
      .toBe(true)
  })

  it('accepts UK domains', () => {
    expect(isValidDomainSearch('fancymadel.co.uk'))
      .toBe(true)
  })

  it('accepts internal hyphens', () => {
    expect(isValidDomainSearch('fancy-madel.com'))
      .toBe(true)
  })

  it.each([
    '',
    ' ',
    '-business.com',
    'business-.com',
    'business..com',
    'business name.com',
    'https://business.com',
    'business.com/path',
    'business@example.com',
    '<script>',
    'a'.repeat(64) + '.com',
  ])('rejects invalid input: %s', value => {
    expect(isValidDomainSearch(value))
      .toBe(false)
  })
})
