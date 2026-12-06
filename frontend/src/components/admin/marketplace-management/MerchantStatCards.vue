<script setup>
import { computed } from 'vue'

import {
  Users,
  UserCheck,
  UserX,
  Clock,
  ShieldCheck,
  CreditCard,
  Wallet,
  CalendarDays,
  MailCheck,
  Store,
  ShieldAlert,
  ClipboardCheck,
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
    title: 'Total Merchants',
    value: props.statistics?.total_merchants,
    description: 'Independent business owners',
    icon: Users,
    tone: 'neutral',
  },
  {
    title: 'Active Storefronts',
    value: props.statistics?.active_merchants,
    description: 'Merchants with active businesses',
    icon: Store,
    tone: 'success',
  },
  {
    title: 'Merchant Profiles',
    value: props.statistics?.initialised_profiles,
    description: 'Initialised governance profiles',
    icon: ClipboardCheck,
    tone: 'neutral',
  },
  {
    title: 'Active Profiles',
    value: props.statistics?.operationally_active_merchants,
    description: 'Profiles marked active',
    icon: UserCheck,
    tone: 'success',
  },
  {
    title: 'Pending Storefronts',
    value: props.statistics?.pending_merchants,
    description: 'Awaiting business approval',
    icon: Clock,
    tone: 'warning',
  },
  {
    title: 'Suspended Storefronts',
    value: props.statistics?.suspended_merchants,
    description: 'Businesses currently suspended',
    icon: UserX,
    tone: 'danger',
  },
  {
    title: 'Suspended Profiles',
    value: props.statistics?.operationally_suspended_merchants,
    description: 'Recorded merchant restrictions',
    icon: ShieldAlert,
    tone: 'danger',
  },
  {
    title: 'Verified Merchants',
    value: props.statistics?.verified_merchants,
    description: 'Independent verification approved',
    icon: ShieldCheck,
    tone: 'success',
  },
  {
    title: 'Email Verified',
    value: props.statistics?.email_verified_merchants,
    description: 'Confirmed account email addresses',
    icon: MailCheck,
    tone: 'success',
  },
  {
    title: 'Payment Accounts',
    value: props.statistics?.payment_accounts,
    description: 'Independent seller accounts',
    icon: CreditCard,
    tone: 'neutral',
  },
  {
    title: 'Payouts Enabled',
    value: props.statistics?.payouts_enabled_accounts,
    description: 'Stripe payout capability',
    icon: Wallet,
    tone: 'success',
  },
  {
    title: 'Registered This Month',
    value: props.statistics?.registered_this_month,
    description: 'New independent business owners',
    icon: CalendarDays,
    tone: 'neutral',
  },
])
</script>

<template>
  <div class="merchant-stat-grid">
    <MarketplaceStatCard
      v-for="card in cards"
      :key="card.title"
      v-bind="card"
      :loading="loading"
    />
  </div>
</template>

<style scoped>
.merchant-stat-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 1200px) {
  .merchant-stat-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .merchant-stat-grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
