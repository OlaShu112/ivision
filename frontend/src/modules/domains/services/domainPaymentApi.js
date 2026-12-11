import { api } from '@/api/http'

export const domainPaymentApi = {
  readiness() {
    return api('/domains/payments/readiness')
  },

  checkout(reference) {
    return api(`/domains/orders/${reference}/checkout`, {
      method: 'POST',
      body: {
        confirmed: true,
      },
      timeout: 360000,
    })
  },

  status(reference) {
    return api(`/domains/orders/${reference}/payment-status`)
  },

  recover(reference) {
    return api(`/domains/orders/${reference}/recover`, {
      method: 'POST',
      body: {
        confirmed: true,
      },
    })
  },
}
