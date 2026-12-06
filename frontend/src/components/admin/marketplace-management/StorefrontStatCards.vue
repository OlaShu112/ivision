<script setup>
import { computed } from 'vue'

import {
  Store,
  CheckCircle,
  Clock,
  ShieldAlert,
  XCircle,
  CreditCard,
  CalendarDays,
  CalendarRange,
} from 'lucide-vue-next'

import MarketplaceStatCard from './MarketplaceStatCard.vue'

const props = defineProps({
  statistics: {
    type: Object,
    default: null,
  },

  loading: {
    type: Boolean,
    default: false,
  },
})

const cards = computed(() => [
  {
    title: 'Total Storefronts',
    value: props.statistics?.total_storefronts,
    description: 'All registered storefronts',
    icon: Store,
    tone: 'neutral',
  },

  {
    title: 'Active Storefronts',
    value: props.statistics?.active_storefronts,
    description: 'Approved storefronts',
    icon: CheckCircle,
    tone: 'success',
  },

  {
    title: 'Pending Approval',
    value: props.statistics?.pending_storefronts,
    description: 'Awaiting administrative review',
    icon: Clock,
    tone: 'warning',
  },

  {
    title: 'Suspended Storefronts',
    value: props.statistics?.suspended_storefronts,
    description: 'Restricted storefronts',
    icon: ShieldAlert,
    tone: 'danger',
  },

  {
    title: 'Rejected Applications',
    value: props.statistics?.rejected_storefronts,
    description: 'Unsuccessful applications',
    icon: XCircle,
    tone: 'danger',
  },

  {
    title: 'Stripe Charges Enabled',
    value: props.statistics?.payment_enabled_storefronts,
    description: 'Stripe Connect charge capability',
    icon: CreditCard,
    tone: 'success',
  },

  {
    title: 'Registered Today',
    value: props.statistics?.registered_today,
    description: 'New storefronts today',
    icon: CalendarDays,
    tone: 'neutral',
  },

  {
    title: 'Registered This Month',
    value: props.statistics?.registered_this_month,
    description: 'New monthly registrations',
    icon: CalendarRange,
    tone: 'neutral',
  },
])
</script>

<template>
  <section
    class="storefront-statistics"
    aria-label="Storefront statistics"
  >
    <MarketplaceStatCard
      v-for="card in cards"
      :key="card.title"
      :title="card.title"
      :value="card.value ?? null"
      :description="card.description"
      :icon="card.icon"
      :tone="card.tone"
      :loading="loading"
    />
  </section>
</template>

<style scoped>
.storefront-statistics {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 1200px) {
  .storefront-statistics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .storefront-statistics {
    grid-template-columns: 1fr;
  }
}
</style>
