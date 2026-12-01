<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'

import {
  LayoutDashboard,
  Coins,
  Globe,
  ArrowLeftRight,
  Tags,
  Settings,
  ClipboardList,
} from 'lucide-vue-next'

const router = useRouter()

const items = [
  {
    label: 'Overview',
    to: '/admin/international',
    icon: LayoutDashboard,
  },
  {
    label: 'Currencies',
    to: '/admin/international/currencies',
    icon: Coins,
  },
  {
    label: 'Countries',
    to: '/admin/international/countries',
    icon: Globe,
  },
  {
    label: 'Exchange Rates',
    to: '/admin/international/exchange-rates',
    icon: ArrowLeftRight,
  },
  {
    label: 'Regional Pricing',
    to: '/admin/international/regional-pricing',
    icon: Tags,
  },
  {
    label: 'Settings',
    to: '/admin/international/settings',
    icon: Settings,
  },
  {
    label: 'Audit History',
    to: '/admin/international/audit',
    icon: ClipboardList,
  },
]

const availableItems = computed(() =>
  items.filter(item =>
    router.getRoutes().some(
      route => route.path === item.to
    )
  )
)
</script>

<template>
  <nav
    class="international-navigation"
    aria-label="International management"
  >
    <RouterLink
      v-for="item in availableItems"
      :key="item.to"
      :to="item.to"
      class="international-nav-link"
      exact-active-class="is-active"
    >
      <component
        :is="item.icon"
        :size="17"
      />

      <span>{{ item.label }}</span>
    </RouterLink>
  </nav>
</template>

<style scoped>
.international-navigation {
  display: flex;
  align-items: center;
  gap: 6px;
  overflow-x: auto;
  border-bottom: 1px solid #e2e8f0;
  padding: 0 0 12px;
}

.international-nav-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 11px 15px;
  border-radius: 7px;
  color: #64748b;
  font-size: 13px;
  font-weight: 500;
  white-space: nowrap;
  text-decoration: none;
  transition: background 0.2s;
}

.international-nav-link:hover {
  background: #f1f5f9;
  color: #172033;
}

.international-nav-link.is-active {
  background: #172033;
  color: #ffffff;
}
</style>