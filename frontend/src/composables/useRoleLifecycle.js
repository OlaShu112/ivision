import { ref } from 'vue'

import { api } from '../api/http'

export function useRoleLifecycle({
  onSuccess = async () => {},
} = {}) {

  const selectedRole = ref(null)

  const selectedAction = ref('')

  const confirmationOpen = ref(false)

  const impactOpen = ref(false)

  const busy = ref(false)

  const error = ref('')

  const successMessage = ref('')

  const supportedActions = [
    'activate',
    'deactivate',
    'archive',
    'duplicate',
  ]

  /*
  |--------------------------------------------------------------------------
  | Role Protection
  |--------------------------------------------------------------------------
  */

  function canModify(role) {
    return Boolean(
      role &&
      !role.is_system &&
      !role.is_protected &&
      role.status !== 'archived'
    )
  }

  function canPerform(action, role) {
    if (!canModify(role)) {
      return false
    }

    switch (action) {

      case 'activate':
        return ['draft', 'inactive'].includes(
          role.status
        )

      case 'deactivate':
        return role.status === 'active'

      case 'archive':
        return ['draft', 'inactive'].includes(
          role.status
        )

      case 'duplicate':
        return true

      default:
        return false
    }
  }

  /*
  |--------------------------------------------------------------------------
  | Open Role Confirmation
  |--------------------------------------------------------------------------
  */

  function openConfirmation(action, role) {
    if (
      busy.value ||
      !supportedActions.includes(action) ||
      !canPerform(action, role)
    ) {
      return false
    }

    error.value = ''

    successMessage.value = ''

    selectedRole.value = { ...role }

    selectedAction.value = action

    confirmationOpen.value = true

    return true
  }

  /*
  |--------------------------------------------------------------------------
  | Close Role Confirmation
  |--------------------------------------------------------------------------
  */

  function closeConfirmation() {
    if (busy.value) {
      return
    }

    confirmationOpen.value = false

    selectedAction.value = ''

    selectedRole.value = null

    error.value = ''
  }

  /*
  |--------------------------------------------------------------------------
  | Permission Impact Assessment
  |--------------------------------------------------------------------------
  */

  function openImpact(role) {
    if (busy.value || !role?.id) {
      return
    }

    selectedRole.value = { ...role }

    impactOpen.value = true
  }

  function closeImpact() {
    impactOpen.value = false

    selectedRole.value = null
  }

  /*
  |--------------------------------------------------------------------------
  | Execute Role Lifecycle Operation
  |--------------------------------------------------------------------------
  */

  async function executeAction({
    action,
    roleId,
    payload,
  }) {

    if (
      busy.value ||
      !confirmationOpen.value ||
      !supportedActions.includes(action) ||
      selectedAction.value !== action ||
      selectedRole.value?.id !== roleId ||
      !canPerform(action, selectedRole.value)
    ) {
      return null
    }

    if (
      payload?.version !== selectedRole.value.version ||
      payload?.confirmed !== true ||
      typeof payload?.reason !== 'string' ||
      payload.reason.trim().length < 5 ||
      payload.reason.trim().length > 500
    ) {
      error.value =
        'A valid change reason, role version and confirmation are required.'

      return null
    }

    const body = {
      version: payload.version,

      confirmed: true,

      reason: payload.reason.trim(),
    }

    if (action === 'duplicate') {

      if (
        typeof payload.name !== 'string' ||
        payload.name.trim().length < 2 ||
        payload.name.trim().length > 150
      ) {
        error.value =
          'Please provide a valid name for the new role.'

        return null
      }

      body.name = payload.name.trim()
    }

    busy.value = true

    error.value = ''

    successMessage.value = ''

    let response

    try {

      response = await api(
        `/admin/access/roles/${encodeURIComponent(roleId)}/${action}`,
        {
          method: 'POST',
          body,
        }
      )

    } catch (exception) {

      error.value =
        exception?.message ||
        'The requested operation could not be confirmed. Refresh the role before retrying.'

      busy.value = false

      return null
    }

    confirmationOpen.value = false

    selectedAction.value = ''

    selectedRole.value = null

    successMessage.value =
      response?.message ||
      'Role operation completed successfully.'

    /*
    |--------------------------------------------------------------------------
    | Refresh After Successful Operation
    |--------------------------------------------------------------------------
    */

    try {

      await onSuccess(response?.data, action)

    } catch {

      successMessage.value +=
        ' Refresh the role list to see the latest information.'

    } finally {

      busy.value = false
    }

    return response?.data ?? null
  }

  function clearMessages() {
    error.value = ''

    successMessage.value = ''
  }

  return {
    selectedRole,

    selectedAction,

    confirmationOpen,

    impactOpen,

    busy,

    error,

    successMessage,

    canModify,

    canPerform,

    openConfirmation,

    closeConfirmation,

    openImpact,

    closeImpact,

    executeAction,

    clearMessages,
  }
}