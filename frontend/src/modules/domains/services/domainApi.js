import { api } from '@/api/http'

export const domainApi = {
  extensions() {
    return api('/domains/extensions')
  },

  pricing(params = {}) {
    return api('/domains/pricing', {
      params,
      timeout: 30000,
    })
  },

  search(query) {
    return api('/domains/search', {
      params: { q: query },
      timeout: 45000,
    })
  },
}
