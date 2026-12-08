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

export const DEFAULT_TEMPLATE = 'ivision-classic'

export const templateRegistry = Object.freeze({
  'ivision-classic': Object.freeze({
    key: 'ivision-classic',
    name: 'IVISION Classic',
    cssClass: 'ivision-template-classic'
  })
})

export function resolveWebsiteTemplate(rendererKey) {
  if (
    typeof rendererKey === 'string' &&
    Object.hasOwn(templateRegistry, rendererKey)
  ) {
    return templateRegistry[rendererKey]
  }

  return null
}
