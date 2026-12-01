/*
|--------------------------------------------------------------------------
| IVISION Business Onboarding
|--------------------------------------------------------------------------
|
| Preserves customer selections throughout the business onboarding journey.
|
| Pricing and entitlement validation remain the responsibility
| of the Laravel backend.
|
*/

export const WEBSITE_TYPES = Object.freeze({
  ecommerce: {
    name: 'E-commerce',
    heading: 'Open Your Store',
    nameLabel: 'Store Name',
    taglineLabel: 'Store Tagline',
    description:
      'Create your own independent online storefront. Choose your business category and start building your online business.',
  },

  corporate: {
    name: 'Corporate',
    heading: 'Create Your Corporate Website',
    nameLabel: 'Company Name',
    taglineLabel: 'Company Tagline',
    description:
      'Establish a professional online presence for your company or organisation.',
  },

  services: {
    name: 'Services',
    heading: 'Open Your Service Business',
    nameLabel: 'Business Name',
    taglineLabel: 'Business Tagline',
    description:
      'Create your professional service website and connect with your customers.',
  },

  portfolio: {
    name: 'Portfolio',
    heading: 'Create Your Portfolio Website',
    nameLabel: 'Portfolio Name',
    taglineLabel: 'Portfolio Tagline',
    description:
      'Showcase your professional projects, creativity and expertise.',
  },
})

function validIdentifier(value) {
  return (
    typeof value === 'string' &&
    /^[a-zA-Z0-9_-]{1,120}$/.test(value)
  )
}

export function getOnboardingSelection(query = {}) {
  const websiteType =
    typeof query.website_type === 'string' &&
    Object.hasOwn(WEBSITE_TYPES, query.website_type)
      ? query.website_type
      : ''

  return {
    website_type: websiteType,

    plan: validIdentifier(query.plan)
      ? query.plan
      : '',

    billing: ['monthly', 'annual'].includes(query.billing)
      ? query.billing
      : '',

    template: validIdentifier(query.template)
      ? query.template
      : '',
  }
}

export function onboardingQuery(query = {}) {
  const selection = getOnboardingSelection(query)

  return Object.fromEntries(
    Object.entries(selection).filter(
      ([, value]) => value !== ''
    )
  )
}

export function getWebsiteSolution(query = {}) {
  const selection = getOnboardingSelection(query)

  return WEBSITE_TYPES[
    selection.website_type || 'ecommerce'
  ]
}

export function hasCompletePackage(query = {}) {
  const selection = getOnboardingSelection(query)

  return Boolean(
    selection.website_type &&
    selection.plan &&
    selection.billing
  )
}