import { describe, it, expect } from 'vitest'

import {
  DEFAULT_TEMPLATE,
  templateRegistry,
  resolveWebsiteTemplate
} from '../../../src/templates/registry'

describe('IVISION Website Template Registry', () => {
  const renderers = [
    'classic',
    'luxe',
    'corporate',
    'services',
    'studio',
    'portfolio'
  ]

  it('registers exactly six official templates', () => {
    expect(Object.keys(templateRegistry)).toHaveLength(6)
  })

  it('uses Classic as the default template', () => {
    expect(DEFAULT_TEMPLATE).toBe('ivision-classic')
  })

  it.each(renderers)(
    'resolves the backend renderer %s',
    (renderer) => {
      expect(resolveWebsiteTemplate(renderer)?.key)
        .toBe(`ivision-${renderer}`)
    }
  )

  it.each(renderers)(
    'resolves the full template key %s',
    (renderer) => {
      expect(resolveWebsiteTemplate(`ivision-${renderer}`))
        .toBe(templateRegistry[`ivision-${renderer}`])
    }
  )

  it.each([
    null,
    undefined,
    '',
    'unknown',
    'constructor',
    '__proto__',
    'toString',
    123
  ])('rejects unsupported renderer %s', (renderer) => {
    expect(resolveWebsiteTemplate(renderer)).toBeNull()
  })

  it('protects the registry from mutation', () => {
    expect(Object.isFrozen(templateRegistry)).toBe(true)

    Object.values(templateRegistry).forEach(template => {
      expect(Object.isFrozen(template)).toBe(true)
    })
  })
})
