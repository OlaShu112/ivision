import { api } from '@/api/http'

const base = '/admin/domains'

export const domainAdminApi = {

  overview() {
    return api(`${base}/overview`)
  },

  extensions(params = {}) {
    return api(`${base}/extensions`, {
      params,
    })
  },

  createExtension(body) {
    return api(`${base}/extensions`, {
      method: 'POST',
      body,
    })
  },

  updateExtension(id, body) {
    return api(`${base}/extensions/${id}`, {
      method: 'PUT',
      body,
    })
  },

  deleteExtension(id) {
    return api(`${base}/extensions/${id}`, {
      method: 'DELETE',
    })
  },

  registrars() {
    return api(`${base}/registrars`)
  },

  saveRegistrarCredentials(environment, body) {
    return api(
      `${base}/registrars/${environment}/credentials`,
      {
        method: 'PUT',
        body,
      }
    )
  },

}

export const domainRegistrarConnectionApi = {
  verify(environment) {
    return api(
      `/admin/domains/registrars/${environment}/verify`,
      {
        method: 'POST',
        timeout: 45000,
      }
    )
  },

  balance(environment) {
    return api(
      `/admin/domains/registrars/${environment}/balance`,
      {
        method: 'GET',
        timeout: 45000,
      }
    )
  },
}

export const domainCatalogueOperationsApi = {
  activate(environment, credentialVersion) {
    return api(
      `/admin/domains/registrars/${environment}/activate`,
      {
        method: 'POST',
        body: {
          credential_version: credentialVersion,
          confirmed: true,
        },
        timeout: 45000,
      }
    )
  },

  deactivate(environment) {
    return api(
      `/admin/domains/registrars/${environment}/deactivate`,
      {
        method: 'POST',
      }
    )
  },

  synchroniseExtensions() {
    return api(
      '/admin/domains/extensions/synchronise',
      {
        method: 'POST',
        timeout: 90000,
      }
    )
  },

  registrarPricing(extension) {
    return api(
      '/admin/domains/registrar-pricing',
      {
        params: { extension },
        timeout: 90000,
      }
    )
  },

  availability(domains) {
    return api(
      '/admin/domains/availability',
      {
        method: 'POST',
        body: { domains },
        timeout: 45000,
      }
    )
  },
}


export const domainRetailPricingApi = {

  prices(params = {}) {
    return api(`${base}/prices`, { params })
  },

  createPrice(body) {
    return api(`${base}/prices`, {
      method: 'POST',
      body,
    })
  },

  updatePrice(id, body) {
    return api(`${base}/prices/${id}`, {
      method: 'PUT',
      body,
    })
  },

  approveCurrencyConversion(id, body) {
    return api(`${base}/prices/${id}/currency-conversion`, {
      method: 'PUT',
      body,
    })
  },

  activatePrice(id) {
    return api(`${base}/prices/${id}/activate`, {
      method: 'POST',
      body: {
        confirmed: true,
      },
    })
  },

  deactivatePrice(id) {
    return api(`${base}/prices/${id}/deactivate`, {
      method: 'POST',
    })
  },

  promotions(params = {}) {
    return api(`${base}/promotions`, { params })
  },

  createPromotion(body) {
    return api(`${base}/promotions`, {
      method: 'POST',
      body,
    })
  },

  activatePromotion(id) {
    return api(`${base}/promotions/${id}/activate`, {
      method: 'POST',
      body: { confirmed: true },
    })
  },

  deactivatePromotion(id) {
    return api(`${base}/promotions/${id}/deactivate`, {
      method: 'POST',
      body: { confirmed: true },
    })
  },

  updatePromotion(id, body) {
    return api(`${base}/promotions/${id}`, {
      method: 'PUT',
      body,
    })
  },
}
