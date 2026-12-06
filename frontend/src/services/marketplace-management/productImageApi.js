import { api } from '@/api/http'

const BASE = '/admin/marketplace/product-images'

function queryString(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
      query.set(key, String(value))
    }
  })

  return query.size ? `?${query.toString()}` : ''
}

export const productImageApi = {
  index(params = {}) {
    return api(`${BASE}${queryString(params)}`)
  },

  statistics() {
    return api(`${BASE}/statistics`)
  },

  gallery(productId) {
    return api(`${BASE}/products/${productId}`)
  },

  upload(productId, payload) {
    const form = new FormData()

    form.append('image', payload.image)
    form.append('alt_text', payload.alt_text || '')
    form.append('is_primary', payload.is_primary ? '1' : '0')
    form.append('approval_version', String(payload.approval_version))

    return api(`${BASE}/products/${productId}`, {
      method: 'POST',
      body: form,
    })
  },

  update(productId, imageId, payload) {
    return api(`${BASE}/products/${productId}/${imageId}`, {
      method: 'PATCH',
      body: payload,
    })
  },

  remove(productId, imageId, version) {
    return api(`${BASE}/products/${productId}/${imageId}`, {
      method: 'DELETE',
      body: {
        approval_version: version,
      },
    })
  },
}

export default productImageApi
