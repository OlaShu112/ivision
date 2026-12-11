/*
|--------------------------------------------------------------------------
| IVISION Website Template Registry
|--------------------------------------------------------------------------
|
| Only implemented renderers are registered here.
| Super Admin controls availability and licensing through the backend.
| A frontend renderer does not grant a template licence.
|
*/

import './classic/classic.css'
import './luxe/luxe.css'
import './corporate/corporate.css'
import './services/services.css'
import './studio/studio.css'
import './portfolio/portfolio.css'

export const DEFAULT_TEMPLATE = 'ivision-classic'

export const templateRegistry = Object.freeze({
  'ivision-classic': Object.freeze({
    key: 'ivision-classic',
    name: 'IVISION Classic',
    cssClass: 'ivision-template-classic'
  }),

  'ivision-luxe': Object.freeze({
    key: 'ivision-luxe',
    name: 'IVISION Luxe',
    cssClass: 'ivision-template-luxe'
  }),

  'ivision-corporate': Object.freeze({
    key: 'ivision-corporate',
    name: 'IVISION Corporate',
    cssClass: 'ivision-template-corporate'
  }),

  'ivision-services': Object.freeze({
    key: 'ivision-services',
    name: 'IVISION Services',
    cssClass: 'ivision-template-services'
  }),

  'ivision-studio': Object.freeze({
    key: 'ivision-studio',
    name: 'IVISION Studio',
    cssClass: 'ivision-template-studio'
  }),

  'ivision-portfolio': Object.freeze({
    key: 'ivision-portfolio',
    name: 'IVISION Portfolio',
    cssClass: 'ivision-template-portfolio'
  })
})

export const rendererRegistry = Object.freeze({
  classic: 'ivision-classic',
  luxe: 'ivision-luxe',
  corporate: 'ivision-corporate',
  services: 'ivision-services',
  studio: 'ivision-studio',
  portfolio: 'ivision-portfolio'
})

export function resolveWebsiteTemplate(rendererKey) {
  if (typeof rendererKey !== 'string') {
    return null
  }

  const key = Object.hasOwn(rendererRegistry, rendererKey)
    ? rendererRegistry[rendererKey]
    : rendererKey

  return Object.hasOwn(templateRegistry, key)
    ? templateRegistry[key]
    : null
}
