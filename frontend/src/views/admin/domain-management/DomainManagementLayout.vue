<script setup>
import { ref, onMounted } from 'vue'

import {
  LayoutDashboard,
  Globe,
  Settings,
  RefreshCw,
} from 'lucide-vue-next'

import { domainAdminApi } from
  '@/services/domain-management/domainAdminApi'

import '@/assets/platform-admin.css'

const loading = ref(true)
const error = ref('')
const overview = ref(null)

const navigation = [
  {
    label: 'Domain Overview',
    to: '/admin/domains/overview',
    icon: LayoutDashboard,
    permission: 'domains.view',
  },
  {
    label: 'Domain Extensions',
    to: '/admin/domains/extensions',
    icon: Globe,
    permission: 'domains.extensions.view',
  },
  {
    label: 'Domain Pricing',
    to: '/admin/domains/pricing',
    icon: Globe,
    permission: 'domains.pricing.view',
  },
  
  {
    label: 'Registrar Settings',
    to: '/admin/domains/registrars',
    icon: Settings,
    permission: 'domains.registrar.view',
  },
]

function permitted(permission) {
  return overview.value?.permissions?.includes(
    permission
  ) === true
}

async function loadAccess() {
  loading.value = true
  error.value = ''
  overview.value = null

  try {
    const response = await domainAdminApi.overview()

    overview.value = response.data
  } catch (exception) {
    error.value =
      exception.message ||
      'Unable to access Domain Management.'
  } finally {
    loading.value = false
  }
}

onMounted(loadAccess)
</script>

<template>
  <section class="platform-admin-page domain-management">

    <header class="page-heading">
      <div class="eyebrow">
        IVISION DOMAIN INTELLIGENCE
      </div>

      <h1>Domain Management</h1>

      <p class="page-description">
        Manage domain registrations, extensions,
        pricing, registrar services and website connections.
      </p>
    </header>

    <div v-if="loading" class="admin-panel">
      Loading domain administration...
    </div>

    <div v-else-if="error" class="admin-panel">
      <p role="alert">{{ error }}</p>

      <button
        class="secondary-button"
        @click="loadAccess"
      >
        <RefreshCw :size="16" />
        Retry
      </button>
    </div>

    <template v-else>

      <nav
        class="domain-navigation"
        aria-label="Domain administration"
      >
        <template
          v-for="item in navigation"
          :key="item.to"
        >
          <RouterLink
            v-if="permitted(item.permission)"
            :to="item.to"
            class="domain-nav-link"
          >
            <component
              :is="item.icon"
              :size="17"
            />

            {{ item.label }}
          </RouterLink>
        </template>
      </nav>

      <div class="domain-breadcrumb">
        Administration / Domains /
        <strong>
          {{
            navigation.find(
              item => item.to === $route.path
            )?.label || 'Overview'
          }}
        </strong>
      </div>

      <RouterView
        :key="$route.path"
        :permissions="overview.permissions"
      />

    </template>

  </section>
</template>

<style scoped>
.domain-navigation {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  padding: 16px;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  margin-bottom: 20px;
}

.domain-nav-link {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 11px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  color: #475569;
  text-decoration: none;
  font-size: 13px;
  font-weight: 600;
}

.domain-nav-link:hover {
  background: #f1f5f9;
}

.domain-nav-link.router-link-active {
  background: #142033;
  color: #fff;
  border-color: #142033;
}

.domain-breadcrumb {
  font-size: 12px;
  color: #64748b;
  margin-bottom: 24px;
}

@media (max-width: 600px) {
  .domain-nav-link {
    flex: 1 1 100%;
  }
}
</style>
