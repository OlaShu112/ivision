import { api } from './http'

const base = '/admin/access'

/*
|--------------------------------------------------------------------------
| Access Overview
|--------------------------------------------------------------------------
*/

export const accessOverviewApi = {

  overview() {
    return api(`${base}/overview`)
  },

  me() {
    return api(`${base}/me`)
  },

}

/*
|--------------------------------------------------------------------------
| User Management
|--------------------------------------------------------------------------
*/

export const accessUserApi = {

  index(params = {}) {
    return api(`${base}/users`, {
      params,
    })
  },

  show(userId) {
    return api(`${base}/users/${userId}`)
  },

  create(data) {
    return api(`${base}/users`, {
      method: 'POST',
      body: data,
    })
  },

  update(userId, data) {
    return api(`${base}/users/${userId}`, {
      method: 'PATCH',
      body: data,
    })
  },

  activate(userId, data = {}) {
    return api(`${base}/users/${userId}/activate`, {
      method: 'POST',
      body: data,
    })
  },

  suspend(userId, data) {
    return api(`${base}/users/${userId}/suspend`, {
      method: 'POST',
      body: data,
    })
  },

  archive(userId, data) {
    return api(`${base}/users/${userId}/archive`, {
      method: 'POST',
      body: data,
    })
  },

  roles(userId) {
    return api(`${base}/users/${userId}/roles`)
  },

  availableRoles(userId) {
    return api(`${base}/users/${userId}/roles/available`)
  },

  assignRoles(userId, data) {
    return api(`${base}/users/${userId}/roles`, {
      method: 'POST',
      body: data,
    })
  },

  revokeRole(userId, assignmentId, data) {
    return api(
      `${base}/users/${userId}/roles/${assignmentId}`,
      {
        method: 'DELETE',
        body: data,
      }
    )
  },

  permissions(userId) {
    return api(`${base}/users/${userId}/permissions`)
  },

  activity(userId, params = {}) {
    return api(`${base}/users/${userId}/activity`, {
      params,
    })
  },

  resetPassword(userId, data = {}) {
    return api(
      `${base}/users/${userId}/reset-password`,
      {
        method: 'POST',
        body: data,
      }
    )
  },

  revokeSessions(userId, data) {
    return api(
      `${base}/users/${userId}/revoke-sessions`,
      {
        method: 'POST',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| Role Management
|--------------------------------------------------------------------------
*/

export const accessRoleApi = {

  index(params = {}) {
    return api(`${base}/roles`, {
      params,
    })
  },

  show(roleId) {
    return api(`${base}/roles/${roleId}`)
  },

  create(data) {
    return api(`${base}/roles`, {
      method: 'POST',
      body: data,
    })
  },

  update(roleId, data) {
    return api(`${base}/roles/${roleId}`, {
      method: 'PATCH',
      body: data,
    })
  },

  duplicate(roleId, data) {
    return api(`${base}/roles/${roleId}/duplicate`, {
      method: 'POST',
      body: data,
    })
  },

  activate(roleId, data) {
    return api(`${base}/roles/${roleId}/activate`, {
      method: 'POST',
      body: data,
    })
  },

  deactivate(roleId, data) {
    return api(`${base}/roles/${roleId}/deactivate`, {
      method: 'POST',
      body: data,
    })
  },

  archive(roleId, data) {
    return api(`${base}/roles/${roleId}/archive`, {
      method: 'POST',
      body: data,
    })
  },

  permissions(roleId) {
    return api(`${base}/roles/${roleId}/permissions`)
  },

  updatePermissions(roleId, data) {
    return api(`${base}/roles/${roleId}/permissions`, {
      method: 'PUT',
      body: data,
    })
  },

  users(roleId, params = {}) {
    return api(`${base}/roles/${roleId}/users`, {
      params,
    })
  },

  impact(roleId) {
    return api(`${base}/roles/${roleId}/impact`)
  },

  history(roleId, params = {}) {
    return api(`${base}/roles/${roleId}/history`, {
      params,
    })
  },

}

/*
|--------------------------------------------------------------------------
| Permission Registry
|--------------------------------------------------------------------------
*/

export const accessPermissionApi = {

  index(params = {}) {
    return api(`${base}/permissions`, {
      params,
    })
  },

}

/*
|--------------------------------------------------------------------------
| Departments
|--------------------------------------------------------------------------
*/

export const accessDepartmentApi = {

  index(params = {}) {
    return api(`${base}/departments`, {
      params,
    })
  },

  show(departmentId) {
    return api(`${base}/departments/${departmentId}`)
  },

  create(data) {
    return api(`${base}/departments`, {
      method: 'POST',
      body: data,
    })
  },

  update(departmentId, data) {
    return api(`${base}/departments/${departmentId}`, {
      method: 'PATCH',
      body: data,
    })
  },

  archive(departmentId, data) {
    return api(
      `${base}/departments/${departmentId}/archive`,
      {
        method: 'POST',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| Employee Invitations
|--------------------------------------------------------------------------
*/

export const accessInvitationApi = {

  index(params = {}) {
    return api(`${base}/invitations`, {
      params,
    })
  },

  create(data) {
    return api(`${base}/invitations`, {
      method: 'POST',
      body: data,
    })
  },

  resend(invitationId) {
    return api(
      `${base}/invitations/${invitationId}/resend`,
      {
        method: 'POST',
      }
    )
  },

  revoke(invitationId, data) {
    return api(
      `${base}/invitations/${invitationId}/revoke`,
      {
        method: 'POST',
        body: data,
      }
    )
  },

}

/*
|--------------------------------------------------------------------------
| IVISION Sessions Management API
|--------------------------------------------------------------------------
*/

export const accessSessionApi = {

  /*
  |--------------------------------------------------------------------------
  | List Employee Sessions
  |--------------------------------------------------------------------------
  */

  index(params = {}) {

    return api(`${base}/sessions`, {
      params,
    })

  },

  /*
  |--------------------------------------------------------------------------
  | Session Statistics
  |--------------------------------------------------------------------------
  */

  statistics() {

    return api(`${base}/sessions/statistics`)

  },

  /*
  |--------------------------------------------------------------------------
  | Session Details
  |--------------------------------------------------------------------------
  */

  show(sessionId) {

    return api(`${base}/sessions/${sessionId}`)

  },

  /*
  |--------------------------------------------------------------------------
  | Revoke Individual Session
  |--------------------------------------------------------------------------
  */

  revoke(sessionId, data) {

    return api(`${base}/sessions/${sessionId}`, {
      method: 'DELETE',
      body: data,
    })

  },

  /*
  |--------------------------------------------------------------------------
  | Bulk Session Revocation
  |--------------------------------------------------------------------------
  */

  bulkRevoke(data) {

    return api(`${base}/sessions/bulk-revoke`, {
      method: 'POST',
      body: data,
    })

  },

  /*
  |--------------------------------------------------------------------------
  | Revoke All Employee Sessions
  |--------------------------------------------------------------------------
  */

  revokeEmployeeSessions(userId, data) {

    return api(`${base}/users/${userId}/revoke-sessions`, {
      method: 'POST',
      body: data,
    })

  },

}

/*
|--------------------------------------------------------------------------
| Access Audit
|--------------------------------------------------------------------------
*/

export const accessAuditApi = {

  index(params = {}) {
    return api(`${base}/audit-logs`, {
      params,
    })
  },

  show(logId) {
    return api(`${base}/audit-logs/${logId}`)
  },

}

/*
|--------------------------------------------------------------------------
| IVISION Access Reviews
|--------------------------------------------------------------------------
*/

export const accessReviewApi = {

  index(params = {}) {
    return api(`${base}/reviews`, {
      params,
    })
  },

  show(reviewId) {
    return api(`${base}/reviews/${reviewId}`)
  },

  create(data) {
    return api(`${base}/reviews`, {
      method: 'POST',
      body: data,
    })
  },

  start(reviewId, data) {
    return api(`${base}/reviews/${reviewId}/start`, {
      method: 'POST',
      body: data,
    })
  },

  complete(reviewId, data) {
    return api(`${base}/reviews/${reviewId}/complete`, {
      method: 'POST',
      body: data,
    })
  },

  cancel(reviewId, data) {
    return api(`${base}/reviews/${reviewId}/cancel`, {
      method: 'POST',
      body: data,
    })
  },

}

/*
|--------------------------------------------------------------------------
| Combined Access Management API
|--------------------------------------------------------------------------
*/

export const accessManagementApi = {

  overview: accessOverviewApi,

  users: accessUserApi,

  roles: accessRoleApi,

  permissions: accessPermissionApi,

  departments: accessDepartmentApi,

  invitations: accessInvitationApi,

  sessions: accessSessionApi,

  audit: accessAuditApi,

  reviews: accessReviewApi,

}

export default accessManagementApi