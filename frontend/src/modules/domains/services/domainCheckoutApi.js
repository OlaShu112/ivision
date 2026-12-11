import { api } from '@/api/http'

export const domainCheckoutApi = {
  createOrder(body) {
    return api('/domains/orders', {
      method: 'POST',
      body,
      timeout: 360000,
    })
  },

  orders(params = {}) {
    return api('/domains/orders', { params })
  },

  order(reference) {
    return api(`/domains/orders/${reference}`)
  },

  contacts() {
    return api('/domains/contacts')
  },

  createContact(body) {
    return api('/domains/contacts', {
      method: 'POST',
      body,
    })
  },

  updateContact(id, body) {
    return api(`/domains/contacts/${id}`, {
      method: 'PUT',
      body,
    })
  },

  deleteContact(id) {
    return api(`/domains/contacts/${id}`, {
      method: 'DELETE',
    })
  },

  review(body) {
    return api('/domains/checkout/review', {
      method: 'POST',
      body,
      timeout: 360000,
    })
  },
}
