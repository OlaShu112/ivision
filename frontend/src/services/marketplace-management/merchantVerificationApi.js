import { api } from '@/api/http'

const BASE = '/admin/marketplace/merchants'

function validId(value) {
  const id = Number(value)

  if (!Number.isSafeInteger(id) || id < 1) {
    throw new Error('Invalid resource identifier.')
  }

  return id
}

function endpoint(merchantId) {
  return `${BASE}/${validId(merchantId)}/verification`
}

export const merchantVerificationApi = {

  history(merchantId, page = 1) {
    return api(
      `${endpoint(merchantId)}?page=${validId(page)}`
    )
  },

  details(merchantId, applicationId) {
    return api(
      `${endpoint(merchantId)}/${validId(applicationId)}`
    )
  },

  submit(merchantId, verificationVersion) {
    return api(endpoint(merchantId), {
      method: 'POST',
      body: {
        verification_version: verificationVersion,
      },
    })
  },

  review(merchantId, applicationId, decision, payload) {
    if (!['approve', 'reject'].includes(decision)) {
      throw new Error('Invalid verification decision.')
    }

    return api(
      `${endpoint(merchantId)}/${validId(applicationId)}/${decision}`,
      {
        method: 'POST',
        body: payload,
      }
    )
  },
}

export default merchantVerificationApi
