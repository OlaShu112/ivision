<script setup>
import DomainPromotionEditor from './DomainPromotionEditor.vue'

import DomainRetailPriceEditor from './DomainRetailPriceEditor.vue'
import DomainCurrencyApproval from './DomainCurrencyApproval.vue'

import { ref, onMounted } from 'vue'
import { RefreshCw } from 'lucide-vue-next'

import {
  domainRetailPricingApi,
} from '@/services/domain-management/domainAdminApi'

const props = defineProps({
  permissions: {
    type: Array,
    default: () => [],
  },
})

const priceEditor = ref(null)

const actionBusy = ref(false)
const actionMessage = ref('')
const prices = ref([])
const promotions = ref([])
const loading = ref(false)
const priceError = ref('')
const promotionError = ref('')

function records(response) {
  const data = response?.data

  if (Array.isArray(data)) return data
  if (Array.isArray(data?.data)) return data.data

  throw new Error('Unexpected API response.')
}

function money(amount, currency = 'GBP') {
  if (amount === null || amount === undefined) {
    return 'Not configured'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency,
  }).format(Number(amount) / 100)
}

function extensionName(item) {
  const extension =
    item.extension?.extension ||
    item.domain_extension?.extension

  return extension
    ? `.${extension.replace(/^\./, '')}`
    : `Extension #${item.domain_extension_id}`
}

function date(value) {
  return value
    ? new Date(value).toLocaleString('en-GB')
    : 'Not configured'
}

async function load() {
  if (loading.value) return

  loading.value = true
  priceError.value = ''
  promotionError.value = ''

  try {
    await Promise.all([
      domainRetailPricingApi.prices()
        .then(response => {
          prices.value = records(response)
        })
        .catch(error => {
          prices.value = []
          priceError.value = error.message
        }),

      domainRetailPricingApi.promotions()
        .then(response => {
          promotions.value = records(response)
        })
        .catch(error => {
          promotions.value = []
          promotionError.value = error.message
        }),
    ])
  } finally {
    loading.value = false
  }
}

async function changePriceStatus(item) {
  if (actionBusy.value || loading.value) return

  if (!props.permissions.includes('domains.pricing.activate')) {
    return
  }

  const activate = !item.is_active

  if (activate && item.starts_at) return

  const confirmed = window.confirm(
    activate
      ? 'Activate this retail price? Any existing active price for the same period will be replaced.'
      : 'Deactivate this retail price?'
  )

  if (!confirmed) return

  actionBusy.value = true
  actionMessage.value = ''
  priceError.value = ''

  try {
    const response = activate
      ? await domainRetailPricingApi.activatePrice(item.id)
      : await domainRetailPricingApi.deactivatePrice(item.id)

    actionMessage.value =
      response.message || 'Pricing status updated.'

    await load()

  } catch (error) {
    priceError.value = error.message
  } finally {
    actionBusy.value = false
  }
}

const promotionEditor = ref(null)
const promotionBusy = ref(false)
const promotionMessage = ref('')

function promotionStatus(item) {
  if (new Date(item.ends_at).getTime() <= Date.now()) {
    return 'Expired'
  }

  if (!item.is_active) return 'Inactive'

  if (new Date(item.starts_at).getTime() > Date.now()) {
    return 'Scheduled'
  }

  return 'Active'
}

async function changePromotionStatus(item) {
  if (
    promotionBusy.value ||
    !props.permissions.includes('domains.promotions.manage')
  ) return

  const confirmed = window.confirm(
    item.is_active
      ? 'Disable this promotion?'
      : 'Enable this promotion?'
  )

  if (!confirmed) return

  promotionBusy.value = true
  promotionError.value = ''
  promotionMessage.value = ''

  try {
    const response = item.is_active
      ? await domainRetailPricingApi.deactivatePromotion(item.id)
      : await domainRetailPricingApi.activatePromotion(item.id)

    promotionMessage.value =
      response.message || 'Promotion status updated.'

    await load()

  } catch (exception) {
    promotionError.value = exception.message
  } finally {
    promotionBusy.value = false
  }
}

onMounted(load)
</script>

<template>
  <article class="admin-panel">
    <div class="panel-heading">
      <div>
        <h2>Retail Pricing</h2>

        <p class="page-description">
          Review configured registration and renewal prices.
        </p>
      </div>

      <button
        type="button"
        class="secondary-button"
        :disabled="loading"
        @click="load"
      >
        <RefreshCw :size="16" />
        {{ loading ? 'Loading...' : 'Refresh' }}
      </button>
    </div>

    <p
      v-if="actionMessage"
      role="status"
      class="success-message"
    >
      {{ actionMessage }}
    </p>

    <p v-if="priceError" role="alert" class="error">
      {{ priceError }}
    </p>

    <template v-else>

      <DomainRetailPriceEditor
        ref="priceEditor"
        :permissions="permissions"
        @saved="load"
      />

      <div class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Extension</th>
            <th>Environment</th>
            <th>Operation</th>
            <th>Period</th>
            <th>Registrar Cost</th>
            <th>Retail Price</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="item in prices" :key="item.id">
            <td>
              <strong>{{ extensionName(item) }}</strong>
            </td>

            <td class="capitalise">
              {{ item.environment }}
            </td>

            <td class="capitalise">
              {{ item.operation }}
            </td>

            <td>{{ item.registration_years }} year(s)</td>

            <td>
              {{
                money(
                  item.registrar_cost_minor,
                  item.cost_currency
                )
              }}
            </td>

            <td>
              <strong>
                {{
                  money(
                    item.retail_price_minor,
                    item.currency
                  )
                }}
              </strong>
            </td>

            <td>
              <span
                class="status"
                :class="{ active: item.is_active }"
              >
                {{
                  item.is_active
                    ? 'Enabled'
                    : 'Inactive'
                }}
              </span>
            </td>
            <td>
              <div class="pricing-row-actions">

                <button
                  v-if="
                    permissions.includes('domains.pricing.manage') &&
                    !item.is_active &&
                    !item.starts_at
                  "
                  type="button"
                  class="secondary-button"
                  :disabled="actionBusy || loading"
                  @click="priceEditor?.edit(item)"
                >
                  Edit
                </button>

                <DomainCurrencyApproval
                  :price="item"
                  :permissions="permissions"
                  @saved="load"
                />

              <button
                v-if="
                  permissions.includes('domains.pricing.activate') &&
                  (item.is_active || !item.starts_at)
                "
                type="button"
                :class="
                  item.is_active
                    ? 'secondary-button'
                    : 'primary-button'
                "
                :disabled="actionBusy || loading"
                @click="changePriceStatus(item)"
              >
                {{ item.is_active ? 'Deactivate' : 'Activate' }}
              </button>

              <span v-else-if="item.starts_at && !item.is_active">
                Historical
              </span>

              <span v-else>—</span>

              </div>
            </td>
          </tr>

          <tr v-if="!prices.length">
            <td colspan="8">
              {{
                loading
                  ? 'Loading retail prices...'
                  : 'No retail prices configured.'
              }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    </template>

    <p class="page-description tax-notice">
      Tax treatment is determined by the central Finance
      configuration and applicable checkout rules.
    </p>
  </article>

  <article class="admin-panel">
    <div class="panel-heading">
      <div>
        <h2>Promotions and Discounts</h2>

        <p class="page-description">
          Review promotional offers for domain extensions.
        </p>
      </div>
    </div>

    <DomainPromotionEditor
      ref="promotionEditor"
      :permissions="permissions"
      @saved="load"
    />

    <p
      v-if="promotionMessage"
      class="success-message"
      role="status"
    >
      {{ promotionMessage }}
    </p>

    <p v-if="promotionError" role="alert" class="error">
      {{ promotionError }}
    </p>

    <div v-else class="table-wrapper">
      <table>
        <thead>
          <tr>
            <th>Promotion</th>
            <th>Extension</th>
            <th>Environment</th>
            <th>Discount</th>
            <th>Starts</th>
            <th>Ends</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <tr v-for="item in promotions" :key="item.id">
            <td>
              <strong>{{ item.name }}</strong>
            </td>

            <td>{{ extensionName(item) }}</td>

            <td class="capitalise">
              {{ item.environment }}
            </td>

            <td>
              {{
                item.discount_type === 'percentage'
                  ? `${item.discount_value / 100}%`
                  : money(
                      item.discount_value,
                      item.currency
                    )
              }}
            </td>

            <td>{{ date(item.starts_at) }}</td>
            <td>{{ date(item.ends_at) }}</td>

            <td>
              <span
                class="status"
                :class="{ active: promotionStatus(item) === 'Active' }" 
              >
                {{
                  promotionStatus(item)
                }}
              </span>
            </td>
            <td>
              <div class="pricing-row-actions">

                <button
                  v-if="
                    permissions.includes('domains.promotions.manage') &&
                    !item.is_active
                  "
                  type="button"
                  class="secondary-button"
                  :disabled="promotionBusy || loading"
                  @click="promotionEditor?.edit(item)"
                >
                  Edit
                </button>

                <button
                  v-if="
                    permissions.includes('domains.promotions.manage') &&
                    (item.is_active || promotionStatus(item) !== 'Expired')
                  "
                  type="button"
                  :class="
                    item.is_active
                      ? 'secondary-button'
                      : 'primary-button'
                  "
                  :disabled="promotionBusy || loading"
                  @click="changePromotionStatus(item)"
                >
                  {{ item.is_active ? 'Disable' : 'Enable' }}
                </button>

              </div>
            </td>
          </tr>

          <tr v-if="!promotions.length">
            <td colspan="8">
              {{
                loading
                  ? 'Loading promotions...'
                  : 'No promotions configured.'
              }}
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </article>
</template>

<style scoped>
.pricing-row-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.success-message {
  color: #047857;
  margin: 12px 0;
}

.capitalise {
  text-transform: capitalize;
}

.error {
  color: #b91c1c;
  padding: 12px 0;
}

.status {
  display: inline-flex;
  padding: 5px 10px;
  border-radius: 6px;
  background: #f1f5f9;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
}

.status.active {
  background: #ecfdf5;
  color: #047857;
}

.tax-notice {
  margin-top: 16px;
}
</style>
