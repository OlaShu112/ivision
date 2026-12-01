import { api } from './http'

/*
|--------------------------------------------------------------------------
| IVISION International Administration API
|--------------------------------------------------------------------------
*/

const base = '/admin/international'

/*
|--------------------------------------------------------------------------
| Query String Builder
|--------------------------------------------------------------------------
*/

function withQuery(path, params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (
      value === undefined ||
      value === null ||
      value === ''
    ) {
      return
    }

    if (typeof value === 'boolean') {
      query.set(key, value ? '1' : '0')
      return
    }

    query.set(key, String(value))
  })

  const search = query.toString()

  return search ? `${path}?${search}` : path
}

/*
|--------------------------------------------------------------------------
| International Overview
|--------------------------------------------------------------------------
*/

export const internationalOverviewApi = {

  overview() {
    return api(`${base}/overview`)
  },

}

/*
|--------------------------------------------------------------------------
| Currency Management
|--------------------------------------------------------------------------
*/

export const internationalCurrencyApi = {

  index(params = {}) {
    return api(
      withQuery(`${base}/currencies`, params)
    )
  },

  show(currencyId) {
    return api(
      `${base}/currencies/${currencyId}`
    )
  },

  update(currencyId, data) {
    return api(
      `${base}/currencies/${currencyId}`,
      {
        method: 'PATCH',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| Country Management
|--------------------------------------------------------------------------
*/

export const internationalCountryApi = {

  index(params = {}) {
    return api(
      withQuery(`${base}/countries`, params)
    )
  },

  show(countryId) {
    return api(
      `${base}/countries/${countryId}`
    )
  },

  update(countryId, data) {
    return api(
      `${base}/countries/${countryId}`,
      {
        method: 'PATCH',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| Exchange Rate Management
|--------------------------------------------------------------------------
*/

export const internationalExchangeRateApi = {

  index(params = {}) {
    return api(
      withQuery(`${base}/exchange-rates`, params)
    )
  },

  show(rateId) {
    return api(
      `${base}/exchange-rates/${rateId}`
    )
  },

  create(data) {
    return api(
      `${base}/exchange-rates`,
      {
        method: 'POST',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| International Settings
|--------------------------------------------------------------------------
*/

export const internationalSettingsApi = {

  index() {
    return api(`${base}/settings`)
  },

  update(data) {
    return api(
      `${base}/settings`,
      {
        method: 'PATCH',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| International Audit History
|--------------------------------------------------------------------------
*/

export const internationalAuditApi = {

  index(params = {}) {
    return api(
      withQuery(`${base}/audit-logs`, params)
    )
  },

  show(logId) {
    return api(
      `${base}/audit-logs/${logId}`
    )
  },

}

/*
|--------------------------------------------------------------------------
| Consolidated International API
|--------------------------------------------------------------------------
*/

export const internationalApi = {

  overview: internationalOverviewApi,

  currencies: internationalCurrencyApi,

  countries: internationalCountryApi,

  exchangeRates: internationalExchangeRateApi,

  settings: internationalSettingsApi,

  audit: internationalAuditApi,

}

export default internationalApi