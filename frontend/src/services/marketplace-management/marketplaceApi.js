import { api } from '@/api/http'

const BASE = '/admin/marketplace'

function validId(id) {
  const value = Number(id)

  if (!Number.isSafeInteger(value) || value < 1) {
    throw new Error('Invalid marketplace record ID.')
  }

  return value
}

function queryString(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (
      value !== null &&
      value !== undefined &&
      value !== ''
    ) {
      query.set(key, String(value))
    }
  })

  const result = query.toString()

  return result ? `?${result}` : ''
}

export const marketplaceApi = {

  /*
  |--------------------------------------------------------------------------
  | Marketplace Overview
  |--------------------------------------------------------------------------
  */

  overview() {
    return api(`${BASE}/overview`)
  },

  /*
  |--------------------------------------------------------------------------
  | Marketplace Activity
  |--------------------------------------------------------------------------
  */

  activities(params = {}) {
    return api(
      `${BASE}/activity${queryString(params)}`
    )
  },

  activityStatistics() {
    return api(`${BASE}/activity/statistics`)
  },

  activityTypes() {
    return api(`${BASE}/activity/types`)
  },

  activityDetails(id) {
    return api(
      `${BASE}/activity/${validId(id)}`
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Storefront Management
  |--------------------------------------------------------------------------
  */

  storefronts(params = {}) {
    return api(
      `${BASE}/storefronts${queryString(params)}`
    )
  },

  storefrontStatistics() {
    return api(
      `${BASE}/storefronts/statistics`
    )
  },

  storefrontCategories() {
    return api(
      `${BASE}/storefronts/categories`
    )
  },

  storefrontDetails(id) {
    return api(
      `${BASE}/storefronts/${validId(id)}`
    )
  },

  eligibleStorefrontOwners(search = '') {
    return api(
      `${BASE}/storefronts/eligible-owners` +
      queryString({ search })
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Storefront Write Operations
  |--------------------------------------------------------------------------
  */

  createStorefront(data) {
    return api(`${BASE}/storefronts`, {
      method: 'POST',
      body: data,
    })
  },

  updateStorefront(id, data) {
    return api(
      `${BASE}/storefronts/${validId(id)}`,
      {
        method: 'PATCH',
        body: data,
      }
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Storefront Lifecycle Operations
  |--------------------------------------------------------------------------
  */

  changeStorefrontStatus(id, operation, data) {
    const allowedOperations = [
      'approve',
      'reject',
      'suspend',
      'reactivate',
    ]

    if (!allowedOperations.includes(operation)) {
      throw new Error(
        'Invalid storefront lifecycle operation.'
      )
    }

    return api(
      `${BASE}/storefronts/${validId(id)}/${operation}`,
      {
        method: 'POST',
        body: data,
      }
    )
  },

  approveStorefront(id, statusVersion) {
    return this.changeStorefrontStatus(
      id,
      'approve',
      {
        status_version: statusVersion,
      }
    )
  },

  rejectStorefront(id, statusVersion, reason) {
    return this.changeStorefrontStatus(
      id,
      'reject',
      {
        status_version: statusVersion,
        reason,
      }
    )
  },

  suspendStorefront(id, statusVersion, reason) {
    return this.changeStorefrontStatus(
      id,
      'suspend',
      {
        status_version: statusVersion,
        reason,
      }
    )
  },

  reactivateStorefront(id, statusVersion) {
    return this.changeStorefrontStatus(
      id,
      'reactivate',
      {
        status_version: statusVersion,
      }
    )
  },

  /*
  |--------------------------------------------------------------------------
  | Storefront Activity
  |--------------------------------------------------------------------------
  */

  storefrontActivity(id, params = {}) {
    return api(
      `${BASE}/activity` +
      queryString({
        ...params,
        store_id: validId(id),
      })
    )
  },
}

export default marketplaceApi
