<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'
import { History, RefreshCw } from 'lucide-vue-next'

import merchantApi from '@/services/marketplace-management/merchantApi'

const props = defineProps({
  storeId: {
    type: [Number, String],
    required: true,
  },
})

const activities = ref([])
const pagination = ref({})
const loading = ref(false)
const error = ref('')

let version = 0
let disposed = false

function formatAction(action) {
  return String(action || 'Marketplace activity')
    .replace(/^marketplace\./, '')
    .replace(/[._]/g, ' ')
    .replace(/^./, value => value.toUpperCase())
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

async function load(page = 1) {
  const currentVersion = ++version

  loading.value = true
  error.value = ''

  try {
    const response = await merchantApi.activity(
      props.storeId,
      {
        page,
        per_page: 10,
        sort_by: 'created_at',
        sort_direction: 'desc',
      }
    )

    const payload = response?.success === true
      ? response
      : response?.data

    if (
      payload?.success !== true ||
      !Array.isArray(payload.data?.activities)
    ) {
      throw new Error('Invalid activity response.')
    }

    if (disposed || currentVersion !== version) return

    activities.value = payload.data.activities
    pagination.value = payload.data.pagination || {}

  } catch (exception) {
    if (disposed || currentVersion !== version) return

    activities.value = []
    pagination.value = {}

    error.value =
      exception?.response?.data?.message ||
      exception?.message ||
      'Activity history unavailable.'

  } finally {
    if (!disposed && currentVersion === version) {
      loading.value = false
    }
  }
}

watch(
  () => props.storeId,
  () => load(1),
  { immediate: true }
)

onBeforeUnmount(() => {
  disposed = true
  version++
})
</script>

<template>
  <section class="mm-card">
    <header class="mm-header">
      <div>
        <h2>Merchant and Storefront Activity</h2>

        <p>
          Marketplace audit events associated
          with this merchant's storefront.
        </p>
      </div>

      <button
        class="mm-button"
        :disabled="loading"
        @click="load(1)"
      >
        <RefreshCw :size="14" />
        Refresh
      </button>
    </header>

    <div v-if="loading" class="mm-empty">
      Loading activity history...
    </div>

    <div
      v-else-if="error"
      class="mm-notice"
      style="margin-top: 20px;"
    >
      {{ error }}
    </div>

    <div
      v-else-if="!activities.length"
      class="mm-empty"
    >
      <History :size="32" />

      <h2>No recorded activity</h2>

      <p>No Marketplace audit events are available.</p>
    </div>

    <div v-else style="margin-top: 24px;">
      <article
        v-for="activity in activities"
        :key="activity.id"
        class="mm-timeline-item"
      >
        <strong>
          {{ formatAction(activity.action) }}
        </strong>

        <p>
          {{ activity.actor_name || 'Actor unavailable' }}
          · {{ formatDate(activity.created_at) }}
        </p>

        <span class="mm-secondary">
          Audit reference #{{ activity.id }}
        </span>
      </article>

      <div class="mm-pagination">
        <p>
          {{ pagination.total ?? 0 }} recorded events
        </p>

        <div class="mm-actions">
          <button
            class="mm-button"
            :disabled="pagination.current_page <= 1"
            @click="load(pagination.current_page - 1)"
          >
            Previous
          </button>

          <button
            class="mm-button"
            :disabled="
              pagination.current_page >= pagination.last_page
            "
            @click="load(pagination.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
