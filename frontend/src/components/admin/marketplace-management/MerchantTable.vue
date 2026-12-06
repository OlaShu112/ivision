<script setup>
import { Eye, Pencil, Users, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import MerchantStatusBadge from './MerchantStatusBadge.vue'

defineProps({
  merchants: {
    type: Array,
    default: () => [],
  },
  pagination: {
    type: Object,
    default: () => ({}),
  },
  capabilities: {
    type: Object,
    default: () => ({}),
  },
  loading: Boolean,
})

defineEmits(['approve', 'view', 'edit', 'page-change'])

function formatDate(value) {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : date.toLocaleDateString('en-GB')
}
</script>

<template>
  <section class="mm-card">
    <div class="mm-header">
      <div>
        <h2>Merchant Directory</h2>
        <p>
          Independent business owners registered
          across the IVISION Marketplace.
        </p>
      </div>

      <strong>
        {{ pagination.total ?? 0 }} merchants
      </strong>
    </div>

    <div v-if="loading" class="mm-empty">
      Loading merchant records...
    </div>

    <div
      v-else-if="!merchants.length"
      class="mm-empty"
    >
      <Users :size="38" />

      <h2>No merchants found</h2>

      <p>
        There are no independent merchants matching
        the current search criteria.
      </p>
    </div>

    <div v-else class="mm-table-wrap">
      <table class="mm-table">
        <thead>
          <tr>
            <th>Merchant</th>
            <th>Business</th>
            <th>Storefront</th>
            <th>Merchant Profile</th>
            <th>Verification</th>
            <th>Registered</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <tr
            v-for="merchant in merchants"
            :key="merchant.id"
          >
            <td>
              <strong>
                {{ merchant.name || merchant.owner_name || '—' }}
              </strong>

              <span class="mm-secondary">
                {{ merchant.email || merchant.owner_email || '—' }}
              </span>

              <span class="mm-secondary">
                {{ merchant.merchant_reference || 'No reference' }}
              </span>
            </td>

            <td>
              <strong>
                {{ merchant.business_name || '—' }}
              </strong>

              <span class="mm-secondary">
                {{ merchant.business_category_name || 'Uncategorised' }}
              </span>
            </td>

            <td>
              <MerchantStatusBadge
                :status="merchant.storefront_status || merchant.status"
                type="storefront"
              />
            </td>

            <td>
              <MerchantStatusBadge
                :status="merchant.merchant_status"
              />
            </td>

            <td>
              <MerchantStatusBadge
                :status="merchant.verification_status"
                type="verification"
              />
            </td>

            <td>
              {{ formatDate(merchant.created_at) }}
            </td>

            <td>
              <div class="mm-actions">
                <button
                  class="mm-button"
                  type="button"
                  @click="$emit('view', merchant.id)"
                >
                  <Eye :size="14" />
                  View
                </button>

<button
                  class="mm-button"
                  type="button"
                  @click="$emit('approve', merchant.id)"
                >
                  <Eye :size="14" />Review &amp; Approve</button>

                <button
                  v-if="
                    capabilities.can_update &&
                    !['pending', 'verified'].includes(
                      merchant.verification_status
                    )
                  "
                  class="mm-button"
                  type="button"
                  @click="$emit('edit', merchant.id)"
                >
                  <Pencil :size="14" />
                  Edit
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div
      v-if="pagination.total > 0"
      class="mm-pagination"
    >
      <p>
        Showing {{ pagination.from ?? 0 }}
        to {{ pagination.to ?? 0 }}
        of {{ pagination.total }} merchants
      </p>

      <div class="mm-actions">
        <button
          class="mm-button"
          :disabled="loading || pagination.current_page <= 1"
          @click="$emit(
            'page-change',
            pagination.current_page - 1
          )"
        >
          <ChevronLeft :size="14" />
          Previous
        </button>

        <p>
          Page {{ pagination.current_page }}
          of {{ pagination.last_page }}
        </p>

        <button
          class="mm-button"
          :disabled="
            loading ||
            pagination.current_page >= pagination.last_page
          "
          @click="$emit(
            'page-change',
            pagination.current_page + 1
          )"
        >
          Next
          <ChevronRight :size="14" />
        </button>
      </div>
    </div>
  </section>
</template>
