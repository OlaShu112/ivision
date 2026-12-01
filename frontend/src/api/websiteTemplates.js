import { api } from './http'

const publicBase = '/website-templates'
const sellerBase = '/seller/website-templates'
const adminBase = '/admin/website-templates'
const assignmentBase = `${sellerBase}/assignments`

/*
|--------------------------------------------------------------------------
| Public Catalogue
|--------------------------------------------------------------------------
*/

export const publicTemplateApi = {
  catalogue: (params = {}) =>
    api(publicBase, { params }),

  featured: () =>
    api(`${publicBase}/featured`),

  categories: () =>
    api(`${publicBase}/categories`),

  details: (slug) =>
    api(`${publicBase}/${encodeURIComponent(slug)}`),
}

/*
|--------------------------------------------------------------------------
| Seller Marketplace
|--------------------------------------------------------------------------
*/

export const sellerTemplateApi = {
  catalogue: (params = {}) =>
    api(sellerBase, { params }),

  licenses: (params = {}) =>
    api(`${sellerBase}/licenses`, { params }),

  entitlement: (id) =>
    api(`${sellerBase}/${id}/entitlement`),

  quote: (id) =>
    api(`${sellerBase}/${id}/quote`),
}

/*
|--------------------------------------------------------------------------
| Website Assignment
|--------------------------------------------------------------------------
*/

export const templateAssignmentApi = {
  assignments: () =>
    api(assignmentBase),

  select: (templateId, versionId = null) =>
    api(`${assignmentBase}/select`, {
      method: 'POST',
      body: {
        template_id: templateId,
        version_id: versionId,
      },
    }),

  switchReport: (templateId, versionId = null) =>
    api(`${assignmentBase}/${templateId}/switch-report`, {
      params: {
        version_id: versionId,
      },
    }),

  switchTemplate: (
    templateId,
    versionId = null,
    confirmed = false
  ) =>
    api(`${assignmentBase}/switch`, {
      method: 'POST',
      body: {
        template_id: templateId,
        version_id: versionId,
        confirmed,
      },
    }),

  updateConfiguration: (configuration, fingerprint) =>
    api(`${assignmentBase}/configuration`, {
      method: 'PUT',
      body: {
        configuration,
        expected_fingerprint: fingerprint,
      },
    }),

  published: () =>
    api(`${assignmentBase}/published`),

  changes: () =>
    api(`${assignmentBase}/changes`),

  availableUpgrade: () =>
    api(`${assignmentBase}/available-upgrade`),
}

/*
|--------------------------------------------------------------------------
| Website Editor
|--------------------------------------------------------------------------
*/

export const templateEditorApi = {
  draft: () =>
    api(`${sellerBase}/editor/draft`),

  schema: () =>
    api(`${sellerBase}/editor/schema`),

  report: () =>
    api(`${sellerBase}/editor/report`),

  readiness: () =>
    api(`${sellerBase}/editor/readiness`),
}

/*
|--------------------------------------------------------------------------
| Official Template Registration
|--------------------------------------------------------------------------
*/

export const templateRegistrationApi = {

  registerOfficial(confirmed = false) {

    return api(
      `${adminBase}/register-official`,
      {
        method: 'POST',

        body: {
          confirmed,
        },
      }
    )

  },

}

/*
|--------------------------------------------------------------------------
| Draft Template Price Management
|--------------------------------------------------------------------------
*/

export const templatePriceWriteApi = {

  create(templateId, data) {

    return api(
      `${adminBase}/${templateId}/prices`,
      {
        method: 'POST',
        body: data,
      }
    )

  },

  update(templateId, priceId, data) {

    return api(
      `${adminBase}/${templateId}/prices/${priceId}`,
      {
        method: 'PUT',
        body: data,
      }
    )

  },

}

/*
|--------------------------------------------------------------------------
| Super Admin Template Management
|--------------------------------------------------------------------------
*/

export const adminTemplateApi = {
  catalogue: (params = {}) =>
    api(adminBase, { params }),

  details: (id) =>
    api(`${adminBase}/${id}`),

  statistics: () =>
    api(`${adminBase}/statistics`),

  definitions: () =>
    api(`${adminBase}/definitions`),

  registrationStatus: () =>
    api(`${adminBase}/registration-status`),

  licenses: (params = {}) =>
    api(`${adminBase}/licenses`, { params }),

  licenseDetails: (id) =>
    api(`${adminBase}/licenses/${id}`),

  licenseStatistics: (params = {}) =>
    api(`${adminBase}/licenses/statistics`, { params }),

  licenseImpact: (id) =>
    api(`${adminBase}/licenses/${id}/impact`),
}

/*
|--------------------------------------------------------------------------
| Administrative Pricing
|--------------------------------------------------------------------------
*/

export const adminTemplatePricingApi = {
  prices: (templateId, params = {}) =>
    api(`${adminBase}/${templateId}/prices`, {
      params,
    }),

  details: (templateId, priceId) =>
    api(`${adminBase}/${templateId}/prices/${priceId}`),

  statistics: (templateId) =>
    api(`${adminBase}/${templateId}/prices/statistics`),

  history: (templateId, params = {}) =>
    api(`${adminBase}/${templateId}/prices/history`, {
      params,
    }),

  calculateDiscount: (original, sale) =>
    api(`${adminBase}/pricing/calculate-discount`, {
      method: 'POST',
      body: {
        original_price_minor: original,
        sale_price_minor: sale,
      },
    }),

  calculatePromotion: (original, basisPoints) =>
    api(`${adminBase}/pricing/calculate-promotion`, {
      method: 'POST',
      body: {
        original_price_minor: original,
        discount_basis_points: basisPoints,
      },
    }),

  activate: (templateId, priceId, reason) =>
    api(`${adminBase}/${templateId}/prices/${priceId}/activate`, {
      method: 'POST',
      body: { reason },
    }),

  deactivate: (templateId, priceId, reason) =>
    api(`${adminBase}/${templateId}/prices/${priceId}/deactivate`, {
      method: 'POST',
      body: { reason },
    }),
}

/*
|--------------------------------------------------------------------------
| Administrative Versions
|--------------------------------------------------------------------------
*/

export const adminTemplateVersionApi = {
  versions: (templateId, params = {}) =>
    api(`${adminBase}/${templateId}/versions`, {
      params,
    }),

  details: (templateId, versionId) =>
    api(`${adminBase}/${templateId}/versions/${versionId}`),

  statistics: (templateId) =>
    api(`${adminBase}/${templateId}/versions/statistics`),

  usage: (templateId, versionId) =>
    api(`${adminBase}/${templateId}/versions/${versionId}/usage`),

  configuration: (templateId, versionId) =>
    api(`${adminBase}/${templateId}/versions/${versionId}/configuration`),

  readiness: (templateId, versionId) =>
    api(`${adminBase}/${templateId}/versions/${versionId}/readiness`),

  suggest: (templateId, increment = 'patch') =>
    api(`${adminBase}/${templateId}/versions/suggest`, {
      params: { increment },
    }),

  duplicate: (
    templateId,
    versionId,
    version = null,
    increment = 'patch'
  ) =>
    api(`${adminBase}/${templateId}/versions/${versionId}/duplicate`, {
      method: 'POST',
      body: {
        version,
        increment,
      },
    }),
}