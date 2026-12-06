<script setup>

import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  ShieldCheck,
  History,
  RefreshCw,
  AlertCircle,
  LoaderCircle,
  ChevronLeft,
  ChevronRight,
  Eye,
  X,
} from 'lucide-vue-next'

import {
  accessAuditApi,
} from '@/api/accessManagement'

import '@/assets/css/employee-access.css'

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const records = ref([])
const statistics = ref({})
const metadata = ref({})

const loading = ref(false)
const detailLoading = ref(false)

const error = ref('')
const detailError = ref('')

const selectedRecord = ref(null)
const detailOpen = ref(false)

const page = ref(1)
const perPage = ref(20)

const filters = ref({

  search: '',

  action: '',

  subject_type: '',

  administrator_id: '',

  date_from: '',

  date_to: '',

})

let requestVersion = 0
let detailVersion = 0
let disposed = false

/*
|--------------------------------------------------------------------------
| Statistics
|--------------------------------------------------------------------------
*/

const cards = computed(() => [

  {
    label: 'Total Audit Events',
    value: statistics.value.total,
  },

  {
    label: 'Events Today',
    value: statistics.value.today,
  },

  {
    label: 'Recorded Administrators',
    value: statistics.value.administrators,
  },

  {
    label: 'Action Types',
    value: statistics.value.action_types,
  },

])

/*
|--------------------------------------------------------------------------
| Formatting
|--------------------------------------------------------------------------
*/

function formatDate(value) {

  if (!value) return 'Not recorded'

  const date = new Date(value)

  if (Number.isNaN(date.getTime())) {

    return 'Not recorded'

  }

  return new Intl.DateTimeFormat('en-GB', {

    dateStyle: 'medium',

    timeStyle: 'short',

  }).format(date)

}

function formatLabel(value) {

  return String(value || 'Not recorded')

    .replace(/[_.-]/g, ' ')

    .replace(/\b\w/g, letter =>
      letter.toUpperCase()
    )

}

function formatSnapshot(value) {

  if (value === null || value === undefined) {

    return 'No snapshot recorded.'

  }

  return JSON.stringify(value, null, 2)

}

/*
|--------------------------------------------------------------------------
| Load Audit Directory
|--------------------------------------------------------------------------
*/

async function loadRecords() {

  const version = ++requestVersion

  loading.value = true

  error.value = ''

  records.value = []

  statistics.value = {}

  metadata.value = {}

  try {

    const params = {

      page: page.value,

      per_page: perPage.value,

    }

    for (
      const [key, value]
      of Object.entries(filters.value)
    ) {

      if (String(value).trim() !== '') {

        params[key] = String(value).trim()

      }

    }

    if (
      params.date_from &&
      params.date_to &&
      params.date_from > params.date_to
    ) {

      throw new Error(
        'The end date must not precede the start date.'
      )

    }

    const response =
      await accessAuditApi.index(params)

    if (
      disposed ||
      version !== requestVersion
    ) return

    if (!Array.isArray(response?.data)) {

      throw new Error(
        'Invalid audit directory response.'
      )

    }

    records.value = response.data

    statistics.value =
      response.statistics || {}

    metadata.value =
      response.meta || {}

  } catch (err) {

    if (
      disposed ||
      version !== requestVersion
    ) return

    error.value = err?.message ||

      'Unable to retrieve audit records.'

  } finally {

    if (
      !disposed &&
      version === requestVersion
    ) {

      loading.value = false

    }

  }

}

/*
|--------------------------------------------------------------------------
| Filters and Pagination
|--------------------------------------------------------------------------
*/

function applyFilters() {

  page.value = 1

  loadRecords()

}

function resetFilters() {

  filters.value = {

    search: '',

    action: '',

    subject_type: '',

    administrator_id: '',

    date_from: '',

    date_to: '',

  }

  applyFilters()

}

function changePage(value) {

  if (
    loading.value ||
    value < 1 ||
    value > Number(metadata.value.last_page || 1)
  ) return

  page.value = value

  loadRecords()

}

/*
|--------------------------------------------------------------------------
| Audit Record Details
|--------------------------------------------------------------------------
*/

async function openRecord(id) {

  const version = ++detailVersion

  detailOpen.value = true

  detailLoading.value = true

  detailError.value = ''

  selectedRecord.value = null

  try {

    const response =
      await accessAuditApi.show(id)

    if (
      disposed ||
      version !== detailVersion
    ) return

    if (
      !response?.data ||
      Number(response.data.id) !== Number(id)
    ) {

      throw new Error(
        'Invalid audit record response.'
      )

    }

    selectedRecord.value = response.data

  } catch (err) {

    if (
      disposed ||
      version !== detailVersion
    ) return

    detailError.value = err?.message ||

      'Unable to retrieve audit record.'

  } finally {

    if (
      !disposed &&
      version === detailVersion
    ) {

      detailLoading.value = false

    }

  }

}

function closeRecord() {

  detailVersion++

  detailOpen.value = false

  detailLoading.value = false

  selectedRecord.value = null

  detailError.value = ''

}

/*
|--------------------------------------------------------------------------
| Lifecycle
|--------------------------------------------------------------------------
*/

onMounted(loadRecords)

onBeforeUnmount(() => {

  disposed = true

  requestVersion++

  detailVersion++

})

</script>

<template>

  <section class="iv-employee-access">

    <header class="iv-access-heading">

      <div>

        <h2>Administrative Audit Logs</h2>

        <p>

          Monitor administrative access changes,
          employee lifecycle events and security activity.

        </p>

      </div>

      <button
        class="iv-access-button"
        :disabled="loading"
        @click="loadRecords"
      >

        <RefreshCw
          :size="17"
          :class="{ 'iv-access-spin': loading }"
        />

        Refresh

      </button>

    </header>

    <div class="iv-access-statistics">

      <article
        v-for="card in cards"
        :key="card.label"
        class="iv-access-statistic"
      >

        <span>{{ card.label }}</span>

        <strong>

          {{ loading ? '—' : card.value ?? '—' }}

        </strong>

      </article>

    </div>

    <div
      v-if="error"
      class="iv-access-notice error"
      role="alert"
    >

      <AlertCircle :size="21" />

      {{ error }}

    </div>

    <article class="iv-access-card">

      <header class="iv-access-card-heading">

        <h3>Access Audit Directory</h3>

        <p>

          Search and inspect recorded administrative actions.

        </p>

      </header>

      <form
        class="audit-filters"
        @submit.prevent="applyFilters"
      >

        <label>

          Search

          <input
            v-model="filters.search"
            class="iv-access-input"
            placeholder="Search audit records..."
            maxlength="150"
          />

        </label>

        <label>

          Action

          <input
            v-model="filters.action"
            class="iv-access-input"
            placeholder="Exact action identifier"
            maxlength="100"
          />

        </label>

        <label>

          Subject Type

          <input
            v-model="filters.subject_type"
            class="iv-access-input"
            placeholder="e.g. staff"
            maxlength="100"
          />

        </label>

        <label>

          Administrator ID

          <input
            v-model="filters.administrator_id"
            class="iv-access-input"
            type="number"
            min="1"
            step="1"
          />

        </label>

        <label>

          From Date

          <input
            v-model="filters.date_from"
            class="iv-access-input"
            type="date"
          />

        </label>

        <label>

          To Date

          <input
            v-model="filters.date_to"
            class="iv-access-input"
            type="date"
          />

        </label>

        <div class="iv-access-actions">

          <button
            type="submit"
            class="iv-access-button primary"
            :disabled="loading"
          >

            Apply Filters

          </button>

          <button
            type="button"
            class="iv-access-button"
            :disabled="loading"
            @click="resetFilters"
          >

            Reset

          </button>

        </div>

      </form>

      <div
        v-if="loading"
        class="iv-access-empty"
      >

        <LoaderCircle
          :size="30"
          class="iv-access-spin"
        />

        Loading audit records...

      </div>

      <div
        v-else-if="error"
        class="iv-access-empty"
      >

        Audit records are unavailable.

      </div>

      <div
        v-else-if="!records.length"
        class="iv-access-empty"
      >

        <History :size="36" />

        <h3>No matching audit records</h3>

        <p>

          No recorded events match the current filters.

        </p>

      </div>

      <div
        v-else
        class="iv-access-table-wrapper"
      >

        <table class="iv-access-table">

          <thead>

            <tr>

              <th>Event ID</th>

              <th>Action</th>

              <th>Administrator</th>

              <th>Subject</th>

              <th>Reason</th>

              <th>Date and Time</th>

              <th>Actions</th>

            </tr>

          </thead>

          <tbody>

            <tr
              v-for="record in records"
              :key="record.id"
            >

              <td>#{{ record.id }}</td>

              <td>

                <strong>

                  {{ formatLabel(record.action) }}

                </strong>

                <small class="audit-action-key">

                  {{ record.action }}

                </small>

              </td>

              <td>

                {{
                  record.administrator_name ||
                  (
                    record.administrator_id
                      ? `Administrator #${record.administrator_id}`
                      : 'Not recorded'
                  )
                }}

              </td>

              <td>

                {{ formatLabel(record.subject_type) }}

                #{{ record.subject_id }}

              </td>

              <td>{{ record.reason }}</td>

              <td>

                {{ formatDate(record.created_at) }}

              </td>

              <td>

                <button
                  class="iv-access-button"
                  @click="openRecord(record.id)"
                >

                  <Eye :size="16" />

                  Inspect

                </button>

              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <footer class="iv-access-pagination">

        <span>

          {{ metadata.total ?? '—' }} matching records

        </span>

        <div class="iv-access-actions">

          <button
            class="iv-access-button"
            :disabled="loading || page <= 1"
            @click="changePage(page - 1)"
          >

            <ChevronLeft :size="16" />

            Previous

          </button>

          <span>

            Page {{ metadata.current_page || page }}

            of {{ metadata.last_page || 1 }}

          </span>

          <button
            class="iv-access-button"
            :disabled="
              loading ||
              page >= Number(metadata.last_page || 1)
            "
            @click="changePage(page + 1)"
          >

            Next

            <ChevronRight :size="16" />

          </button>

        </div>

      </footer>

    </article>

    <div class="iv-access-notice">

      <ShieldCheck :size="24" />

      <div>

        <strong>Protected Audit Records</strong>

        <p>

          Administrative audit records are read-only
          through this interface.

          Changes to access rights must be performed
          through the authorised management modules.

        </p>

      </div>

    </div>

    <Teleport to="body">

      <div
        v-if="detailOpen"
        class="audit-modal-backdrop"
        @click.self="closeRecord"
        @keydown.esc="closeRecord"
      >

        <section
          class="audit-modal"
          role="dialog"
          aria-modal="true"
          aria-labelledby="audit-detail-title"
        >

          <header class="audit-modal-header">

            <h3 id="audit-detail-title">

              Audit Record Details

            </h3>

            <button
              class="iv-access-button"
              aria-label="Close audit details"
              @click="closeRecord"
            >

              <X :size="20" />

            </button>

          </header>

          <div class="audit-modal-body">

            <div
              v-if="detailLoading"
              class="iv-access-empty"
            >

              Loading audit record...

            </div>

            <div
              v-else-if="detailError"
              class="iv-access-notice error"
              role="alert"
            >

              {{ detailError }}

            </div>

            <template v-else-if="selectedRecord">

              <div class="iv-access-field">

                <span>Event ID</span>

                <strong>

                  #{{ selectedRecord.id }}

                </strong>

              </div>

              <div class="iv-access-field">

                <span>Action</span>

                <strong>

                  {{ selectedRecord.action }}

                </strong>

              </div>

              <div class="iv-access-field">

                <span>Administrator</span>

                <strong>

                  {{
                    selectedRecord.administrator_name ||
                    selectedRecord.administrator_id ||
                    'Not recorded'
                  }}

                </strong>

              </div>

              <div class="iv-access-field">

                <span>Subject</span>

                <strong>

                  {{ selectedRecord.subject_type }}

                  #{{ selectedRecord.subject_id }}

                </strong>

              </div>

              <div class="iv-access-field">

                <span>Recorded At</span>

                <strong>

                  {{ formatDate(selectedRecord.created_at) }}

                </strong>

              </div>

              <div class="iv-access-field">

                <span>IP Address</span>

                <strong>

                  {{
                    selectedRecord.ip_address ||
                    'Not recorded'
                  }}

                </strong>

              </div>

              <h4>Administrative Reason</h4>

              <p>{{ selectedRecord.reason }}</p>

              <h4>User Agent</h4>

              <p>

                {{
                  selectedRecord.user_agent ||
                  'Not recorded'
                }}

              </p>

              <div class="snapshot-grid">

                <article>

                  <h4>Before Change</h4>

                  <pre>{{
                    formatSnapshot(selectedRecord.before)
                  }}</pre>

                </article>

                <article>

                  <h4>After Change</h4>

                  <pre>{{
                    formatSnapshot(selectedRecord.after)
                  }}</pre>

                </article>

              </div>

            </template>

          </div>

          <footer class="audit-modal-footer">

            <button
              class="iv-access-button"
              @click="closeRecord"
            >

              Close

            </button>

          </footer>

        </section>

      </div>

    </Teleport>

  </section>

</template>

<style scoped>

.audit-filters {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  padding: 22px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.audit-filters label {
  display: flex;
  flex-direction: column;
  gap: 8px;
  min-width: 0;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
}

.audit-filters input {
  width: 100%;
  min-width: 0;
}

.audit-filters .iv-access-actions {
  grid-column: 1 / -1;
}

.audit-action-key {
  display: block;
  margin-top: 5px;
  color: #64748b;
  overflow-wrap: anywhere;
}

.audit-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  background: rgba(15, 23, 42, .55);
}

.audit-modal {
  width: 100%;
  max-width: 1000px;
  max-height: 90dvh;
  overflow-y: auto;
  border-radius: 12px;
  background: #fff;
  color: #172033;
  box-shadow: 0 20px 60px rgba(15, 23, 42, .2);
}

.audit-modal-header,
.audit-modal-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 20px 24px;
  border-bottom: 1px solid #e2e8f0;
}

.audit-modal-header h3 {
  margin: 0;
  font-size: 18px;
}

.audit-modal-body {
  padding: 24px;
  font-size: 13px;
  line-height: 1.7;
  overflow-wrap: anywhere;
}

.audit-modal-footer {
  justify-content: flex-end;
  border-top: 1px solid #e2e8f0;
  border-bottom: 0;
  background: #f8fafc;
}

.snapshot-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  margin-top: 20px;
}

.snapshot-grid article {
  min-width: 0;
}

.snapshot-grid pre {
  max-height: 350px;
  overflow: auto;
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
  font-size: 12px;
  line-height: 1.7;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

@media (max-width: 1000px) {

  .audit-filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

}

@media (max-width: 650px) {

  .audit-filters,
  .snapshot-grid {
    grid-template-columns: 1fr;
  }

  .audit-modal-body,
  .audit-modal-header,
  .audit-modal-footer {
    padding: 16px;
  }

}

</style>