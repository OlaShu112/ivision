import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  useEmployeeAuthStore,
} from '@/stores/employeeAuth'

/*
|--------------------------------------------------------------------------
| IVISION Employee Authentication Challenge Countdown
|--------------------------------------------------------------------------
*/

export function useEmployeeChallenge() {

  const employeeAuth = useEmployeeAuthStore()

  const now = ref(Date.now())

  let timer = null

  const remainingSeconds = computed(() => {

    const expiresAt = Date.parse(
      employeeAuth.challengeExpiresAt || ''
    )

    if (
      !employeeAuth.challengeToken ||
      !Number.isFinite(expiresAt)
    ) {

      return 0

    }

    return Math.max(

      0,

      Math.ceil(
        (expiresAt - now.value) / 1000
      )

    )

  })

  const expired = computed(() =>
    remainingSeconds.value === 0
  )

  const expiring = computed(() =>
    remainingSeconds.value <= 60
  )

  const formattedTime = computed(() => {

    const minutes = Math.floor(
      remainingSeconds.value / 60
    )

    const seconds =
      remainingSeconds.value % 60

    return [

      String(minutes).padStart(2, '0'),

      String(seconds).padStart(2, '0'),

    ].join(':')

  })

  onMounted(() => {

    now.value = Date.now()

    timer = window.setInterval(() => {

      now.value = Date.now()

    }, 1000)

  })

  onBeforeUnmount(() => {

    if (timer !== null) {

      window.clearInterval(timer)

    }

  })

  return {

    remainingSeconds,

    expired,

    expiring,

    formattedTime,

  }

}