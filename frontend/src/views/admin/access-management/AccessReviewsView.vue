<script setup>

import { ref, onMounted } from 'vue'

import {
  accessReviewApi,
} from '@/api/accessManagement'

const reviews = ref([])
const statistics = ref({})
const meta = ref({})

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')

const search = ref('')
const status = ref('')
const page = ref(1)

const selected = ref(null)
const creating = ref(false)
const action = ref('')

const employeeId = ref('')
const dueAt = ref('')
const reason = ref('')
const outcome = ref('access_approved')

const outcomes = [
  'access_approved',
  'changes_required',
  'access_removal_required',
  'further_investigation',
]

let requestVersion = 0

function label(value) {
  return String(value || 'Not recorded')
    .replaceAll('_', ' ')
    .replace(/\b\w/g, letter => letter.toUpperCase())
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleString('en-GB')
}

async function load() {

  const version = ++requestVersion

  loading.value = true
  error.value = ''

  try {

    const response = await accessReviewApi.index({
      search: search.value || undefined,
      status: status.value || undefined,
      page: page.value,
      per_page: 20,
    })

    if (version !== requestVersion) return

    reviews.value = response.data || []
    statistics.value = response.statistics || {}
    meta.value = response.meta || {}

  } catch (err) {

    if (version === requestVersion) {
      error.value = err.message || 'Unable to load reviews.'
    }

  } finally {

    if (version === requestVersion) {
      loading.value = false
    }

  }

}

function applyFilters() {
  page.value = 1
  load()
}

function changePage(value) {
  page.value = value
  load()
}

async function inspect(review) {

  if (saving.value) return

  error.value = ''

  try {

    const response = await accessReviewApi.show(review.id)

    selected.value = response.data
    creating.value = false
    action.value = ''
    reason.value = ''

  } catch (err) {

    error.value = err.message || 'Unable to open review.'

  }

}

function openCreate() {

  selected.value = null
  creating.value = true
  employeeId.value = ''
  dueAt.value = ''
  reason.value = ''
  error.value = ''

}

function closePanel() {

  if (saving.value) return

  selected.value = null
  creating.value = false
  action.value = ''
  reason.value = ''

}

async function createReview() {

  if (saving.value) return

  saving.value = true
  error.value = ''
  success.value = ''

  try {

    await accessReviewApi.create({
      user_id: Number(employeeId.value),
      due_at: new Date(dueAt.value).toISOString(),
      reason: reason.value.trim(),
    })

    creating.value = false
    success.value = 'Access review created successfully.'

    await load()

  } catch (err) {

    error.value = err.message || 'Unable to create review.'

  } finally {

    saving.value = false

  }

}

async function updateReview() {

  if (!selected.value || saving.value) return

  if (!['start', 'complete', 'cancel'].includes(action.value)) {
    return
  }

  saving.value = true
  error.value = ''
  success.value = ''

  try {

    const payload = {
      reason: reason.value.trim(),
    }

    if (action.value === 'complete') {
      payload.outcome = outcome.value
    }

    const response = await accessReviewApi[action.value](
      selected.value.id,
      payload
    )

    selected.value = response.data

    action.value = ''
    reason.value = ''

    success.value = 'Access review updated successfully.'

    await load()

  } catch (err) {

    error.value = err.message || 'Unable to update review.'

  } finally {

    saving.value = false

  }

}

onMounted(load)

</script>

<template>

  <section class="review-page">

    <header class="review-heading">

      <div>
        <h1>Access Reviews</h1>

        <p>
          Review employee roles, permissions and
          continued access to IVISION.
        </p>
      </div>

      <button
        class="primary"
        @click="openCreate"
      >
        + Create Review
      </button>

    </header>

    <div
      v-if="error"
      class="notice error"
      role="alert"
    >
      {{ error }}
    </div>

    <div
      v-if="success"
      class="notice success"
      role="status"
    >
      {{ success }}
    </div>

    <div class="statistics">

      <article
        v-for="key in [
          'total',
          'pending',
          'in_progress',
          'completed',
          'overdue',
          'cancelled'
        ]"
        :key="key"
        class="statistic"
      >

        <span>{{ label(key) }}</span>

        <strong>{{ statistics[key] ?? '—' }}</strong>

      </article>

    </div>

    <section class="panel">

      <form
        class="filters"
        @submit.prevent="applyFilters"
      >

        <input
          v-model="search"
          placeholder="Search employee name or email"
          aria-label="Search employees"
        />

        <select
          v-model="status"
          aria-label="Review status"
        >
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="in_progress">In progress</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>

        <button type="submit">Search</button>

        <button
          type="button"
          @click="load"
        >
          Refresh
        </button>

      </form>

      <div v-if="loading" class="empty">
        Loading access reviews...
      </div>

      <div
        v-else-if="!reviews.length"
        class="empty"
      >
        No access reviews found.
      </div>

      <div v-else class="table-wrapper">

        <table>

          <thead>
            <tr>
              <th>Employee</th>
              <th>Reviewer</th>
              <th>Status</th>
              <th>Due date</th>
              <th>Outcome</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>

            <tr
              v-for="review in reviews"
              :key="review.id"
            >

              <td>
                <strong>
                  {{ review.employee?.name }}
                </strong>

                <small>
                  {{ review.employee?.email }}
                </small>
              </td>

              <td>
                {{ review.reviewer?.name || 'Unassigned' }}
              </td>

              <td>
                <span
                  class="status"
                  :class="review.status"
                >
                  {{ label(review.status) }}
                </span>

                <small v-if="review.overdue">
                  Overdue
                </small>
              </td>

              <td>
                {{ formatDate(review.due_at) }}
              </td>

              <td>
                {{ label(review.outcome) }}
              </td>

              <td>
                <button @click="inspect(review)">
                  View
                </button>
              </td>

            </tr>

          </tbody>

        </table>

      </div>

      <footer class="pagination">

        <span>
          {{ meta.total ?? 0 }} reviews
        </span>

        <button
          :disabled="loading || page <= 1"
          @click="changePage(page - 1)"
        >
          Previous
        </button>

        <span>
          Page {{ page }} of {{ meta.last_page || 1 }}
        </span>

        <button
          :disabled="
            loading || page >= (meta.last_page || 1)
          "
          @click="changePage(page + 1)"
        >
          Next
        </button>

      </footer>

    </section>

    <section v-if="creating" class="panel detail-panel">

      <header class="review-heading">
        <h2>Create Access Review</h2>

        <button @click="closePanel">Close</button>
      </header>

      <form
        class="review-form"
        @submit.prevent="createReview"
      >

        <label>
          Employee user ID

          <input
            v-model="employeeId"
            type="number"
            min="1"
            required
          />
        </label>

        <label>
          Review deadline

          <input
            v-model="dueAt"
            type="datetime-local"
            required
          />
        </label>

        <label>
          Reason for review

          <textarea
            v-model="reason"
            minlength="5"
            maxlength="500"
            required
          />
        </label>

        <button
          class="primary"
          :disabled="saving"
          type="submit"
        >
          {{ saving ? 'Creating...' : 'Create Review' }}
        </button>

      </form>

    </section>

    <section v-if="selected" class="panel detail-panel">

      <header class="review-heading">

        <div>
          <h2>Review #{{ selected.id }}</h2>

          <p>{{ selected.employee?.name }}</p>
        </div>

        <button @click="closePanel">Close</button>

      </header>

      <p>Status: {{ label(selected.status) }}</p>

      <p>Outcome: {{ label(selected.outcome) }}</p>

      <p>Deadline: {{ formatDate(selected.due_at) }}</p>

      <p>Notes: {{ selected.notes || '—' }}</p>

      <h3>Recorded Role Snapshot</h3>

      <ul>
        <li
          v-for="(role, index) in selected.roles_snapshot"
          :key="index"
        >
          {{ role.name || role.slug }}
        </li>
      </ul>

      <p v-if="!selected.roles_snapshot?.length">
        No active roles recorded.
      </p>

      <h3>Recorded Permission Snapshot</h3>

      <ul>
        <li
          v-for="permission in selected.permissions_snapshot"
          :key="permission"
        >
          {{ permission }}
        </li>
      </ul>

      <p v-if="!selected.permissions_snapshot?.length">
        No verified permissions recorded.
      </p>

      <div class="actions">

        <button
          v-if="selected.status === 'pending'"
          @click="action = 'start'"
        >
          Start Review
        </button>

        <button
          v-if="selected.status === 'in_progress'"
          @click="action = 'complete'"
        >
          Complete Review
        </button>

        <button
          v-if="['pending', 'in_progress'].includes(selected.status)"
          @click="action = 'cancel'"
        >
          Cancel Review
        </button>

      </div>

      <form
        v-if="action"
        class="review-form"
        @submit.prevent="updateReview"
      >

        <h3>{{ label(action) }} Review</h3>

        <label v-if="action === 'complete'">

          Review outcome

          <select v-model="outcome">

            <option
              v-for="item in outcomes"
              :key="item"
              :value="item"
            >
              {{ label(item) }}
            </option>

          </select>

        </label>

        <label>

          Administrative reason

          <textarea
            v-model="reason"
            minlength="5"
            maxlength="500"
            required
          />

        </label>

        <p>
          Review decisions do not automatically
          modify employee permissions.
        </p>

        <button
          type="submit"
          class="primary"
          :disabled="saving"
        >
          {{ saving ? 'Saving...' : 'Confirm Action' }}
        </button>

      </form>

    </section>

  </section>

</template>

<style scoped>

.review-page {
  display: grid;
  gap: 24px;
  color: #142033;
}

.review-heading {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

h1, h2, h3 {
  margin: 0;
  font-weight: 600;
}

h1 {
  font-size: 26px;
}

p {
  color: #64748b;
  line-height: 1.6;
}

.statistics {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.statistic,
.panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 20px;
}

.statistic {
  display: grid;
  gap: 12px;
}

.statistic span {
  font-size: 13px;
  color: #64748b;
}

.statistic strong {
  font-size: 28px;
}

.filters,
.actions,
.pagination {
  display: flex;
  gap: 12px;
  align-items: center;
  flex-wrap: wrap;
}

.filters {
  margin-bottom: 20px;
}

input,
select,
textarea,
button {
  font: inherit;
  border: 1px solid #dbe2ea;
  border-radius: 6px;
  padding: 10px 12px;
  background: #ffffff;
  color: #142033;
}

button {
  cursor: pointer;
}

button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.primary {
  background: #142033;
  color: #ffffff;
  border-color: #142033;
}

.table-wrapper {
  overflow-x: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 13px;
}

th,
td {
  padding: 15px 12px;
  border-bottom: 1px solid #e2e8f0;
}

th {
  color: #64748b;
  font-weight: 500;
  background: #f8fafc;
}

small {
  display: block;
  color: #64748b;
  margin-top: 5px;
}

.status {
  display: inline-block;
  border-radius: 5px;
  padding: 5px 8px;
  background: #f1f5f9;
  font-size: 12px;
}

.status.completed {
  background: #ecfdf5;
  color: #047857;
}

.status.in_progress {
  background: #eff6ff;
  color: #1d4ed8;
}

.status.pending {
  background: #fffbeb;
  color: #92400e;
}

.pagination {
  justify-content: flex-end;
  margin-top: 20px;
  font-size: 13px;
}

.detail-panel {
  display: grid;
  gap: 16px;
}

.review-form {
  display: grid;
  gap: 18px;
  max-width: 650px;
}

.review-form label {
  display: grid;
  gap: 8px;
  font-size: 14px;
}

textarea {
  min-height: 100px;
  resize: vertical;
}

.notice {
  padding: 14px;
  border-radius: 6px;
}

.notice.error {
  background: #fef2f2;
  color: #b91c1c;
}

.notice.success {
  background: #ecfdf5;
  color: #047857;
}

.empty {
  padding: 35px;
  text-align: center;
  color: #64748b;
}

@media (max-width: 768px) {

  .statistics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filters > * {
    width: 100%;
  }

}

</style>