<script setup>
import { ref, computed, watch } from 'vue'

import {
  Plus,
  Pencil,
  CheckCircle,
  XCircle,
  Send,
  Trash2,
  X,
  Wallet
} from 'lucide-vue-next'

import { financeApi } from '@/services/financeApi'

import {
  formatMoney,
  financeError,
  localDate
} from '@/utils/finance'

const props = defineProps({
  resource: {
    type: String,
    required: true
  },

  record: {
    type: Object,
    default: null
  },

  currency: {
    type: String,
    default: 'gbp'
  }
})

const emit = defineEmits(['changed'])

const supported = computed(() =>
  ['invoices', 'expenses', 'credit-notes']
    .includes(props.resource)
)

const operation = ref('')
const form = ref({})
const busy = ref(false)
const error = ref('')
const success = ref('')
const categories = ref([])
const taxRates = ref([])
const invoiceItems = ref([])
const invoice = ref(null)
const target = ref(null)

const invoiceTypes = [
  'service',
  'subscription',
  'usage',
  'commission',
  'adjustment',
  'other'
]

const currencies = ['gbp', 'usd', 'eur', 'ngn']

const titles = {
  createInvoice: 'Create invoice',
  addItem: 'Add invoice item',
  removeItem: 'Remove invoice item',
  issueInvoice: 'Issue invoice',
  voidInvoice: 'Void invoice',
  createExpense: 'Create expense',
  updateExpense: 'Edit expense',
  approveExpense: 'Approve expense',
  rejectExpense: 'Reject expense',
  markExpensePaid: 'Record expense payment',
  cancelExpense: 'Cancel expense',
  createCreditNote: 'Create credit note',
  issueCreditNote: 'Issue credit note',
  voidCreditNote: 'Void credit note'
}

const title = computed(() =>
  titles[operation.value] || 'Finance operation'
)

const confirmationOnly = computed(() =>
  [
    'removeItem',
    'issueInvoice',
    'voidInvoice',
    'approveExpense',
    'cancelExpense',
    'issueCreditNote',
    'voidCreditNote'
  ].includes(operation.value)
)

function unpack(response) {
  return response?.data ?? response
}

function minor(value) {
  const input = String(value ?? '0').trim()

  if (!/^\d{1,9}(\.\d{1,2})?$/.test(input)) {
    throw new Error(
      'Enter a valid monetary amount with up to two decimal places.'
    )
  }

  const [whole, fraction = ''] = input.split('.')

  return Number(whole) * 100
    + Number(fraction.padEnd(2, '0'))
}

function major(value) {
  return (Number(value || 0) / 100).toFixed(2)
}

async function refreshInvoice() {
  invoice.value = null
  invoiceItems.value = []

  if (
    props.resource !== 'invoices' ||
    !props.record?.id
  ) return

  const id = props.record.id

  try {
    const response = await financeApi.invoice(id)

    if (props.record?.id !== id) return

    invoice.value = unpack(response)
    invoiceItems.value = invoice.value?.items || []

  } catch (exception) {
    error.value = financeError(exception)
  }
}

async function open(action, item = null) {
  if (busy.value) return

  error.value = ''
  success.value = ''
  operation.value = action

  target.value = props.record
    ? { ...props.record }
    : null

  const record = target.value || {}

  form.value = {
    currency: record.currency || props.currency,
    store_id: '',
    type: 'service',
    due_at: '',
    notes: '',
    description: '',
    quantity: 1,
    unit_price: '',
    discount: '0',
    platform_tax_rate_id: '',
    platform_expense_category_id: '',
    title: '',
    supplier: '',
    subtotal: '',
    tax: '0',
    expense_date: localDate(),
    is_recurring: false,
    recurring_interval: '',
    platform_invoice_id: '',
    amount: '',
    reason: '',
    payment_method: 'bank_transfer',
    item_id: item?.id || null
  }

  if (action === 'updateExpense') {
    Object.assign(form.value, {
      platform_expense_category_id:
        record.platform_expense_category_id,

      title: record.title || '',
      supplier: record.supplier || '',
      description: record.description || '',
      subtotal: major(record.subtotal_minor),
      tax: major(record.tax_minor),
      expense_date:
        String(record.expense_date || '').slice(0, 10),

      is_recurring: Boolean(record.is_recurring),
      recurring_interval:
        record.recurring_interval || '',

      notes: record.notes || ''
    })
  }

  busy.value = true

  try {
    if (
      ['createExpense', 'updateExpense'].includes(action)
    ) {
      const response =
        await financeApi.expenseCategories()

      categories.value = unpack(response)
    }

    if (action === 'addItem') {
      const response = await financeApi.taxRates()
      taxRates.value = unpack(response)
    }

  } catch (exception) {
    error.value = financeError(exception)

  } finally {
    busy.value = false
  }
}

function close() {
  if (busy.value) return

  operation.value = ''
  target.value = null
  error.value = ''
}

function create() {
  const actions = {
    invoices: 'createInvoice',
    expenses: 'createExpense',
    'credit-notes': 'createCreditNote'
  }

  open(actions[props.resource])
}

async function submit() {
  if (busy.value || !operation.value) return

  busy.value = true
  error.value = ''
  success.value = ''

  const data = form.value
  const id = target.value?.id
  const action = operation.value

  try {
    let response

    switch (action) {

      case 'createInvoice':

        response = await financeApi.createInvoice({
          store_id: Number(data.store_id),
          type: data.type,
          currency: data.currency,
          due_at: data.due_at || null,
          notes: data.notes || null
        })

        break

      case 'addItem':

        response = await financeApi.addInvoiceItem(
          id,
          {
            type: data.type,
            description: data.description,
            quantity: Number(data.quantity),
            unit_price_minor: minor(data.unit_price),
            discount_minor: minor(data.discount),
            platform_tax_rate_id:
              data.platform_tax_rate_id
                ? Number(data.platform_tax_rate_id)
                : null
          }
        )

        break

      case 'removeItem':

        response = await financeApi.removeInvoiceItem(
          id,
          data.item_id
        )

        break

      case 'issueInvoice':

        response = await financeApi.issueInvoice(id)
        break

      case 'voidInvoice':

        response = await financeApi.voidInvoice(id)
        break

      case 'createExpense':
      case 'updateExpense': {

        const payload = {
          platform_expense_category_id:
            Number(data.platform_expense_category_id),

          title: data.title,
          supplier: data.supplier || null,
          description: data.description || null,
          subtotal_minor: minor(data.subtotal),
          tax_minor: minor(data.tax),
          currency: data.currency,
          expense_date: data.expense_date,
          is_recurring: data.is_recurring,
          recurring_interval: data.is_recurring
            ? data.recurring_interval
            : null,

          notes: data.notes || null
        }

        response = action === 'createExpense'
          ? await financeApi.createExpense(payload)
          : await financeApi.updateExpense(id, payload)

        break
      }

      case 'approveExpense':

        response = await financeApi.approveExpense(id)
        break

      case 'rejectExpense':

        response = await financeApi.rejectExpense(
          id,
          data.reason
        )

        break

      case 'markExpensePaid':

        response = await financeApi.markExpensePaid(
          id,
          data.payment_method
        )

        break

      case 'cancelExpense':

        response = await financeApi.cancelExpense(id)
        break

      case 'createCreditNote':

        response = await financeApi.createCreditNote({
          platform_invoice_id:
            Number(data.platform_invoice_id),

          amount_minor: minor(data.amount),
          tax_minor: minor(data.tax),
          reason: data.reason
        })

        break

      case 'issueCreditNote':

        response = await financeApi.issueCreditNote(id)
        break

      case 'voidCreditNote':

        response = await financeApi.voidCreditNote(id)
        break

      default:
        throw new Error('Unsupported Finance operation.')
    }

    success.value = response?.message
      || 'Financial operation completed successfully.'

    operation.value = ''
    target.value = null

    emit('changed', unpack(response))

  } catch (exception) {
    error.value = financeError(exception)

  } finally {
    busy.value = false
  }
}

watch(
  () => [props.resource, props.record?.id],
  () => {
    if (!busy.value) close()
    refreshInvoice()
  },
  { immediate: true }
)
</script>

<template>
  <div v-if="supported" class="finance-crud">

    <p
      v-if="success"
      class="finance-crud-success"
      role="status"
    >
      {{ success }}
    </p>

    <div
      v-if="error && !operation"
      class="finance-error"
    >
      {{ error }}
    </div>

    <button
      v-if="!record"
      class="finance-button finance-button-primary"
      :disabled="busy"
      @click="create"
    >
      <Plus :size="17" />

      {{ resource === 'invoices'
        ? 'Create invoice'
        : resource === 'expenses'
          ? 'Create expense'
          : 'Create credit note' }}
    </button>

    <template v-else>

      <!-- Invoice management -->

      <template v-if="resource === 'invoices'">

        <div
          v-if="invoice"
          class="finance-crud-invoice-items"
        >

          <h3>Invoice items</h3>

          <div class="finance-table-wrapper">
            <table class="finance-table">

              <thead>
                <tr>
                  <th>Description</th>
                  <th>Quantity</th>
                  <th>Unit price</th>
                  <th>Total</th>
                  <th>Actions</th>
                </tr>
              </thead>

              <tbody>
                <tr
                  v-for="item in invoiceItems"
                  :key="item.id"
                >
                  <td>{{ item.description }}</td>
                  <td>{{ item.quantity }}</td>

                  <td>
                    {{ formatMoney(
                      item.unit_price_minor,
                      invoice.currency
                    ) }}
                  </td>

                  <td>
                    {{ formatMoney(
                      item.total_minor,
                      invoice.currency
                    ) }}
                  </td>

                  <td>
                    <button
                      v-if="invoice.status === 'draft'"
                      class="finance-button"
                      :disabled="busy"
                      @click="open('removeItem', item)"
                    >
                      <Trash2 :size="15" />
                      Remove
                    </button>
                  </td>
                </tr>
              </tbody>

            </table>
          </div>

          <p v-if="!invoiceItems.length">
            No invoice items added.
          </p>

          <div class="finance-crud-total">
            Invoice total:
            <strong>
              {{ formatMoney(
                invoice.total_minor,
                invoice.currency
              ) }}
            </strong>
          </div>

          <div class="finance-crud-buttons">

            <template v-if="invoice.status === 'draft'">

              <button
                class="finance-button"
                :disabled="busy"
                @click="open('addItem')"
              >
                <Plus :size="16" />
                Add item
              </button>

              <button
                class="finance-button finance-button-primary"
                :disabled="busy || !invoiceItems.length"
                @click="open('issueInvoice')"
              >
                <Send :size="16" />
                Issue invoice
              </button>

            </template>

            <button
              v-if="['draft', 'open', 'overdue'].includes(invoice.status)"
              class="finance-button finance-button-danger"
              :disabled="busy"
              @click="open('voidInvoice')"
            >
              <XCircle :size="16" />
              Void invoice
            </button>

          </div>
        </div>

      </template>

      <!-- Expense management -->

      <div
        v-if="resource === 'expenses'"
        class="finance-crud-buttons"
      >

        <template v-if="record.status === 'pending'">

          <button
            class="finance-button"
            :disabled="busy"
            @click="open('updateExpense')"
          >
            <Pencil :size="16" />
            Edit
          </button>

          <button
            class="finance-button finance-button-primary"
            :disabled="busy"
            @click="open('approveExpense')"
          >
            <CheckCircle :size="16" />
            Approve
          </button>

          <button
            class="finance-button finance-button-danger"
            :disabled="busy"
            @click="open('rejectExpense')"
          >
            Reject
          </button>

        </template>

        <button
          v-if="record.status === 'approved'"
          class="finance-button finance-button-primary"
          :disabled="busy"
          @click="open('markExpensePaid')"
        >
          <Wallet :size="16" />
          Record payment
        </button>

        <button
          v-if="['pending', 'approved'].includes(record.status)"
          class="finance-button finance-button-danger"
          :disabled="busy"
          @click="open('cancelExpense')"
        >
          Cancel expense
        </button>

      </div>

      <!-- Credit note management -->

      <div
        v-if="resource === 'credit-notes' && record.status === 'draft'"
        class="finance-crud-buttons"
      >

        <button
          class="finance-button finance-button-primary"
          :disabled="busy"
          @click="open('issueCreditNote')"
        >
          <Send :size="16" />
          Issue credit note
        </button>

        <button
          class="finance-button finance-button-danger"
          :disabled="busy"
          @click="open('voidCreditNote')"
        >
          Void credit note
        </button>

      </div>

    </template>

    <!-- Financial operation form -->

    <Teleport to="body">

      <div
        v-if="operation"
        class="finance-crud-overlay"
        @click.self="close"
      >

        <form
          class="finance-crud-modal"
          role="dialog"
          aria-modal="true"
          :aria-label="title"
          @submit.prevent="submit"
          @keydown.esc="close"
        >

          <header class="finance-crud-header">

            <div>
              <span class="finance-crud-eyebrow">
                IVISION FINANCE
              </span>

              <h2>{{ title }}</h2>

              <p>Live financial operation</p>
            </div>

            <button
              type="button"
              class="finance-button"
              :disabled="busy"
              aria-label="Close"
              @click="close"
            >
              <X :size="20" />
            </button>

          </header>

          <div class="finance-crud-body">

            <div class="finance-crud-warning">
              This operation requests a change to live
              financial records. Verify all information
              before continuing.
            </div>

            <div
              v-if="error"
              class="finance-error"
              role="alert"
            >
              {{ error }}
            </div>

            <div
              v-if="confirmationOnly"
              class="finance-crud-confirmation"
            >
              Confirm that you want to perform:
              <strong>{{ title }}</strong>

              <p>
                Record ID: {{ target?.id }}
              </p>
            </div>

            <div
              v-else
              class="finance-crud-form-grid"
            >

              <!-- Create invoice -->

              <template v-if="operation === 'createInvoice'">

                <label>
                  Business / Store ID
                  <input
                    v-model="form.store_id"
                    type="number"
                    min="1"
                    required
                  />
                </label>

                <label>
                  Invoice type
                  <select v-model="form.type">
                    <option
                      v-for="type in invoiceTypes"
                      :key="type"
                      :value="type"
                    >
                      {{ type }}
                    </option>
                  </select>
                </label>

                <label>
                  Currency
                  <select v-model="form.currency">
                    <option
                      v-for="currency in currencies"
                      :key="currency"
                      :value="currency"
                    >
                      {{ currency.toUpperCase() }}
                    </option>
                  </select>
                </label>

                <label>
                  Due date
                  <input
                    v-model="form.due_at"
                    type="date"
                  />
                </label>

              </template>

              <!-- Add invoice item -->

              <template v-if="operation === 'addItem'">

                <label class="finance-crud-full">
                  Description
                  <input
                    v-model="form.description"
                    maxlength="255"
                    required
                  />
                </label>

                <label>
                  Item type
                  <select v-model="form.type">
                    <option
                      v-for="type in invoiceTypes"
                      :key="type"
                      :value="type"
                    >
                      {{ type }}
                    </option>
                  </select>
                </label>

                <label>
                  Quantity
                  <input
                    v-model="form.quantity"
                    type="number"
                    min="1"
                    max="10000"
                    required
                  />
                </label>

                <label>
                  Unit price
                  <input
                    v-model="form.unit_price"
                    type="number"
                    min="0"
                    step="0.01"
                    required
                  />
                </label>

                <label>
                  Discount
                  <input
                    v-model="form.discount"
                    type="number"
                    min="0"
                    step="0.01"
                  />
                </label>

                <label class="finance-crud-full">
                  Tax rate
                  <select v-model="form.platform_tax_rate_id">
                    <option value="">No tax rate</option>

                    <option
                      v-for="rate in taxRates.filter(r => r.is_active)"
                      :key="rate.id"
                      :value="rate.id"
                    >
                      {{ rate.name }}
                      ({{ rate.percentage }}%)
                    </option>
                  </select>
                </label>

              </template>

              <!-- Expense form -->

              <template
                v-if="['createExpense', 'updateExpense'].includes(operation)"
              >

                <label class="finance-crud-full">
                  Expense title
                  <input
                    v-model="form.title"
                    maxlength="255"
                    required
                  />
                </label>

                <label>
                  Expense category
                  <select
                    v-model="form.platform_expense_category_id"
                    required
                  >
                    <option value="">
                      Select category
                    </option>

                    <option
                      v-for="category in categories.filter(c => c.is_active)"
                      :key="category.id"
                      :value="category.id"
                    >
                      {{ category.name }}
                    </option>
                  </select>
                </label>

                <label>
                  Supplier
                  <input
                    v-model="form.supplier"
                    maxlength="255"
                  />
                </label>

                <label>
                  Subtotal
                  <input
                    v-model="form.subtotal"
                    type="number"
                    min="0.01"
                    step="0.01"
                    required
                  />
                </label>

                <label>
                  Tax amount
                  <input
                    v-model="form.tax"
                    type="number"
                    min="0"
                    step="0.01"
                  />
                </label>

                <label>
                  Currency
                  <select v-model="form.currency">
                    <option
                      v-for="currency in currencies"
                      :key="currency"
                      :value="currency"
                    >
                      {{ currency.toUpperCase() }}
                    </option>
                  </select>
                </label>

                <label>
                  Expense date
                  <input
                    v-model="form.expense_date"
                    type="date"
                    required
                  />
                </label>

                <label class="finance-crud-full">
                  Description
                  <textarea
                    v-model="form.description"
                    maxlength="5000"
                    rows="3"
                  />
                </label>

                <label class="finance-crud-checkbox">
                  <input
                    v-model="form.is_recurring"
                    type="checkbox"
                  />
                  Recurring expense
                </label>

                <label v-if="form.is_recurring">
                  Recurring interval
                  <select
                    v-model="form.recurring_interval"
                    required
                  >
                    <option value="">Select interval</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                    <option value="quarterly">Quarterly</option>
                    <option value="annual">Annual</option>
                  </select>
                </label>

              </template>

              <!-- Credit note form -->

              <template v-if="operation === 'createCreditNote'">

                <label class="finance-crud-full">
                  Original invoice ID
                  <input
                    v-model="form.platform_invoice_id"
                    type="number"
                    min="1"
                    required
                  />
                </label>

                <label>
                  Credit amount
                  <input
                    v-model="form.amount"
                    type="number"
                    min="0.01"
                    step="0.01"
                    required
                  />
                </label>

                <label>
                  Included tax amount
                  <input
                    v-model="form.tax"
                    type="number"
                    min="0"
                    step="0.01"
                  />
                </label>

              </template>

              <label
                v-if="['createCreditNote', 'rejectExpense'].includes(operation)"
                class="finance-crud-full"
              >
                Reason
                <textarea
                  v-model="form.reason"
                  rows="4"
                  :maxlength="operation === 'rejectExpense' ? 2000 : 5000"
                  required
                />
              </label>

              <template v-if="operation === 'markExpensePaid'">

                <div class="finance-crud-warning finance-crud-full">
                  Only record this expense as paid if the
                  payment has actually been made.
                  This does not initiate a money transfer.
                </div>

                <label class="finance-crud-full">
                  Payment method
                  <select v-model="form.payment_method">
                    <option value="bank_transfer">
                      Bank transfer
                    </option>
                    <option value="card">Card</option>
                    <option value="cash">Cash</option>
                    <option value="direct_debit">
                      Direct debit
                    </option>
                    <option value="other">Other</option>
                  </select>
                </label>

              </template>

              <label
                v-if="['createInvoice', 'createExpense', 'updateExpense'].includes(operation)"
                class="finance-crud-full"
              >
                Additional notes
                <textarea
                  v-model="form.notes"
                  rows="3"
                  maxlength="5000"
                />
              </label>

            </div>

          </div>

          <footer class="finance-crud-footer">

            <button
              type="button"
              class="finance-button"
              :disabled="busy"
              @click="close"
            >
              Cancel
            </button>

            <button
              type="submit"
              class="finance-button finance-button-primary"
              :disabled="busy"
            >
              {{ busy ? 'Processing...' : title }}
            </button>

          </footer>

        </form>

      </div>

    </Teleport>

  </div>
</template>
