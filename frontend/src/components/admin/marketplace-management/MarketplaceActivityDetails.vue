<script setup>
import {
  ref,
  watch,
  nextTick,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import {
  X,
  Activity,
  ShieldCheck,
  User,
  Store,
  CalendarDays,
  Hash,
  AlertCircle,
  LoaderCircle,
  LockKeyhole,
} from 'lucide-vue-next'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },

  activity: {
    type: Object,
    default: null,
  },

  loading: {
    type: Boolean,
    default: false,
  },

  error: {
    type: String,
    default: '',
  },
})

const emit = defineEmits([
  'close',
  'retry',
])

const dialog = ref(null)

let previousFocus = null

function formatAction(action) {
  return String(action || 'Marketplace Activity')
    .replace(/^marketplace\./, '')
    .replace(/[._-]/g, ' ')
    .replace(/\b\w/g, letter =>
      letter.toUpperCase()
    )
}

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(
    String(value).replace(' ', 'T')
  )

  if (Number.isNaN(date.getTime())) {
    return value
  }

  return new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'full',
    timeStyle: 'medium',
  }).format(date)
}

async function synchroniseDialog(open) {
  await nextTick()

  if (!dialog.value) return

  if (open && props.open) {
    if (!dialog.value.open) {
      previousFocus = document.activeElement
      dialog.value.showModal()
    }
  } else if (dialog.value.open) {
    dialog.value.close()

    if (previousFocus?.isConnected) {
      previousFocus.focus()
    }
  }
}

function requestClose() {
  emit('close')
}

function handleBackdrop(event) {
  if (event.target === dialog.value) {
    requestClose()
  }
}

watch(
  () => props.open,
  synchroniseDialog
)

onMounted(() => {
  synchroniseDialog(props.open)
})

onBeforeUnmount(() => {
  if (dialog.value?.open) {
    dialog.value.close()
  }

  if (previousFocus?.isConnected) {
    previousFocus.focus()
  }
})
</script>

<template>
  <Teleport to="body">

    <dialog
      ref="dialog"
      class="activity-dialog"
      aria-labelledby="activity-details-title"
      @cancel.prevent="requestClose"
      @click="handleBackdrop"
    >

      <div class="dialog-panel">

        <header class="dialog-header">

          <div class="header-icon">
            <Activity :size="23" />
          </div>

          <div class="header-text">
            <span>IVISION MARKETPLACE</span>

            <h2 id="activity-details-title">
              Activity Details
            </h2>
          </div>

          <button
            type="button"
            class="close-button"
            aria-label="Close activity details"
            autofocus
            @click="requestClose"
          >
            <X :size="22" />
          </button>

        </header>

        <div class="dialog-content">

          <div
            v-if="loading"
            class="state-message"
            role="status"
          >
            <LoaderCircle
              :size="32"
              class="spinner"
            />

            <h3>Loading activity details</h3>

            <p>
              Retrieving the selected marketplace record.
            </p>
          </div>

          <div
            v-else-if="error"
            class="state-message error-state"
            role="alert"
          >
            <AlertCircle :size="32" />

            <h3>Unable to load activity</h3>

            <p>{{ error }}</p>

            <button
              type="button"
              class="secondary-button"
              @click="emit('retry')"
            >
              Try again
            </button>
          </div>

          <template v-else-if="activity">

            <section class="event-summary">

              <div class="summary-icon">
                <Activity :size="25" />
              </div>

              <div>
                <span>RECORDED ACTIVITY</span>

                <h3>
                  {{ formatAction(activity.action) }}
                </h3>

                <p>{{ activity.action }}</p>
              </div>

            </section>

            <section class="details-section">

              <h3>
                <Hash :size="17" />
                Activity Information
              </h3>

              <dl>
                <div>
                  <dt>Activity ID</dt>
                  <dd>#{{ activity.id }}</dd>
                </div>

                <div>
                  <dt>Activity type</dt>
                  <dd>
                    {{ formatAction(activity.action) }}
                  </dd>
                </div>

                <div>
                  <dt>Action identifier</dt>
                  <dd>{{ activity.action }}</dd>
                </div>

                <div>
                  <dt>Entity type</dt>
                  <dd>
                    {{ activity.entity_type || '—' }}
                  </dd>
                </div>

                <div>
                  <dt>Entity ID</dt>
                  <dd>
                    {{ activity.entity_id ?? '—' }}
                  </dd>
                </div>
              </dl>

            </section>

            <section class="details-section">

              <h3>
                <User :size="17" />
                Performed By
              </h3>

              <dl>
                <div>
                  <dt>Actor name</dt>
                  <dd>
                    {{
                      activity.actor_name ||
                      (
                        activity.user_id
                          ? `User #${activity.user_id}`
                          : 'System'
                      )
                    }}
                  </dd>
                </div>

                <div>
                  <dt>User ID</dt>
                  <dd>
                    {{ activity.user_id ?? '—' }}
                  </dd>
                </div>

                <div>
                  <dt>Current actor role</dt>
                  <dd>
                    {{ activity.actor_role || '—' }}
                  </dd>
                </div>
              </dl>

            </section>

            <section class="details-section">

              <h3>
                <Store :size="17" />
                Storefront Information
              </h3>

              <dl>
                <div>
                  <dt>Storefront</dt>
                  <dd>
                    {{
                      activity.storefront_name ||
                      (
                        activity.store_id
                          ? `Store #${activity.store_id}`
                          : 'Platform-level activity'
                      )
                    }}
                  </dd>
                </div>

                <div>
                  <dt>Storefront ID</dt>
                  <dd>
                    {{ activity.store_id ?? '—' }}
                  </dd>
                </div>
              </dl>

            </section>

            <section class="details-section">

              <h3>
                <CalendarDays :size="17" />
                Activity Timestamp
              </h3>

              <dl>
                <div>
                  <dt>Recorded at</dt>
                  <dd>
                    {{ formatDate(activity.created_at) }}
                  </dd>
                </div>
              </dl>

            </section>

            <section class="security-notice">

              <ShieldCheck :size="22" />

              <div>
                <strong>Protected Activity Record</strong>

                <p>
                  This record is read-only in Marketplace
                  Management. Restricted internal audit
                  metadata is not displayed.
                </p>
              </div>

            </section>

          </template>

          <div
            v-else
            class="state-message"
          >
            <Activity :size="30" />
            <p>No activity record selected.</p>
          </div>

        </div>

        <footer class="dialog-footer">

          <span>
            <LockKeyhole :size="15" />
            Read-only record
          </span>

          <button
            type="button"
            class="primary-button"
            @click="requestClose"
          >
            Close
          </button>

        </footer>

      </div>

    </dialog>

  </Teleport>
</template>

<style scoped>
.activity-dialog {
  position: fixed;
  inset: 0 0 0 auto;
  width: min(580px, 100vw);
  max-width: 100vw;
  height: 100dvh;
  max-height: 100dvh;
  margin: 0;
  padding: 0;
  border: none;
  background: #ffffff;
  color: #172033;
  box-shadow: -10px 0 45px rgba(15, 23, 42, 0.16);
}

.activity-dialog::backdrop {
  background: rgba(15, 23, 42, 0.45);
}

.dialog-panel {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.dialog-header {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 23px;
  border-bottom: 1px solid #e2e8f0;
}

.header-icon,
.summary-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 46px;
  height: 46px;
  flex-shrink: 0;
  background: #f1f5f9;
  border-radius: 10px;
  color: #334155;
}

.header-text {
  flex: 1;
}

.header-text span,
.event-summary span {
  font-size: 10px;
  letter-spacing: 0.08em;
  font-weight: 700;
  color: #64748b;
}

.header-text h2 {
  margin: 5px 0 0;
  font-size: 20px;
  font-weight: 650;
}

.close-button {
  display: flex;
  padding: 7px;
  border: 0;
  background: transparent;
  border-radius: 6px;
  color: #64748b;
  cursor: pointer;
}

.close-button:hover {
  background: #f1f5f9;
}

.dialog-content {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  padding: 23px;
}

.event-summary {
  display: flex;
  align-items: flex-start;
  gap: 15px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  background: #f8fafc;
  margin-bottom: 24px;
}

.event-summary h3 {
  margin: 7px 0;
  font-size: 17px;
  color: #172033;
}

.event-summary p {
  margin: 0;
  font-size: 12px;
  color: #64748b;
  overflow-wrap: anywhere;
}

.details-section {
  margin-bottom: 20px;
  padding: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
}

.details-section h3 {
  display: flex;
  align-items: center;
  gap: 9px;
  margin: 0 0 15px;
  font-size: 14px;
  font-weight: 600;
}

dl {
  margin: 0;
}

dl > div {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 15px;
  padding: 12px 0;
  border-bottom: 1px solid #f1f5f9;
}

dl > div:last-child {
  border-bottom: 0;
  padding-bottom: 0;
}

dt {
  flex-shrink: 0;
  font-size: 12px;
  color: #64748b;
}

dd {
  margin: 0;
  font-size: 12px;
  font-weight: 600;
  text-align: right;
  overflow-wrap: anywhere;
}

.security-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 16px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  color: #475569;
}

.security-notice svg {
  flex-shrink: 0;
}

.security-notice strong {
  font-size: 13px;
}

.security-notice p {
  margin: 6px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

.dialog-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding: 18px 23px;
  border-top: 1px solid #e2e8f0;
}

.dialog-footer span {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 12px;
  color: #64748b;
}

.primary-button,
.secondary-button {
  padding: 10px 19px;
  border-radius: 7px;
  font: inherit;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.primary-button {
  background: #172033;
  color: #ffffff;
  border: 1px solid #172033;
}

.secondary-button {
  background: #ffffff;
  color: #334155;
  border: 1px solid #cbd5e1;
}

.state-message {
  padding: 55px 15px;
  text-align: center;
  color: #64748b;
}

.state-message h3 {
  font-size: 16px;
  color: #334155;
}

.state-message p {
  font-size: 13px;
  line-height: 1.6;
}

.error-state {
  color: #b91c1c;
}

.spinner {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .spinner {
    animation: none;
  }
}

@media (max-width: 600px) {
  .dialog-header,
  .dialog-content,
  .dialog-footer {
    padding: 16px;
  }
}
</style>
