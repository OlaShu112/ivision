
<script setup>

import { computed } from 'vue'
import { useRoute } from 'vue-router'

import {
  ShieldCheck,
  Users,
  KeyRound,
  Building2,
  Mail,
  Monitor,
  ClipboardCheck,
  History,
  LayoutDashboard,
} from 'lucide-vue-next'

const route = useRoute()

const navigation = [

  {
    label: 'Access Overview',
    to: '/admin/access/overview',
    icon: LayoutDashboard,
    enabled: true,
  },

  {
    label: 'User Management',
    to: '/admin/access/users',
    icon: Users,
    enabled: true,
  },

  {
    label: 'Role Management',
    to: '/admin/access/roles',
    icon: ShieldCheck,
    enabled: true,
  },

  {
    label: 'Permissions',
    to: '/admin/access/permissions',
    icon: KeyRound,
    enabled: false,
  },

  {
    label: 'Departments',
    to: '/admin/access/departments',
    icon: Building2,
    enabled: false,
  },

  /*
  |--------------------------------------------------------------------------
  | IVISION Employee Invitations
  |--------------------------------------------------------------------------
  */

  {
    label: 'Employee Invitations',

    to: '/admin/access/invitations',

    icon: Mail,

    enabled: true,
  },

  {
    label: 'Active Sessions',
    to: '/admin/access/sessions',
    icon: Monitor,
    enabled: false,
  },

  {
    label: 'Access Reviews',
    to: '/admin/access/reviews',
    icon: ClipboardCheck,
    enabled: false,
  },

  {
    label: 'Access Audit',
    to: '/admin/access/audit-logs',
    icon: History,
    enabled: false,
  },

]

const pageTitle = computed(
  () => route.meta.title || 'Access Management'
)

function isActive(item) {

  return route.path === item.to
    || route.path.startsWith(`${item.to}/`)

}

</script>

<template>

  <section class="access-layout">

    <header class="access-header">

      <div class="header-icon">

        <ShieldCheck :size="28" />

      </div>

      <div>

        <span class="eyebrow">
          IVISION SECURITY
        </span>

        <h1>Access Management</h1>

        <p>
          Manage platform employees, roles,
          permissions and administrative access.
        </p>

      </div>

    </header>

    <nav
      class="access-navigation"
      aria-label="Access Management"
    >

      <template
        v-for="item in navigation"
        :key="item.to"
      >

        <RouterLink
          v-if="item.enabled"
          :to="item.to"
          class="navigation-item"
          :class="{ active: isActive(item) }"
        >

          <component
            :is="item.icon"
            :size="17"
          />

          {{ item.label }}

        </RouterLink>

        <span
          v-else
          class="navigation-item disabled"
          aria-disabled="true"
          title="Awaiting implementation"
        >

          <component
            :is="item.icon"
            :size="17"
          />

          {{ item.label }}

        </span>

      </template>

    </nav>

    <div class="access-breadcrumb">

      <span>Administration</span>

      <span>/</span>

      <span>Access Management</span>

      <span>/</span>

      <strong>{{ pageTitle }}</strong>

    </div>

    <main class="access-content">

      <RouterView />

    </main>

  </section>

</template>

<style scoped>

.access-layout {
  display: flex;
  flex-direction: column;
  gap: 24px;
  min-width: 0;
  color: #172033;
}

.access-header {
  display: flex;
  align-items: center;
  gap: 20px;
  padding: 26px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.header-icon {
  width: 60px;
  height: 60px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: #111827;
  color: #ffffff;
  border-radius: 12px;
}

.eyebrow {
  color: #64748b;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.5px;
}

.access-header h1 {
  margin: 7px 0;
  font-size: 25px;
  font-weight: 700;
}

.access-header p {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.access-navigation {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding: 10px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  border-radius: 10px;
}

.navigation-item {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 12px 15px;
  border-radius: 7px;
  text-decoration: none;
  color: #475569;
  font-size: 12px;
  font-weight: 600;
}

.navigation-item:hover:not(.disabled) {
  background: #f1f5f9;
}

.navigation-item.active {
  background: #111827;
  color: #ffffff;
}

.navigation-item.disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.access-breadcrumb {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 9px;
  color: #64748b;
  font-size: 12px;
}

.access-breadcrumb strong {
  color: #172033;
}

.access-content {
  min-width: 0;
}

@media (max-width: 768px) {

  .access-header {
    padding: 18px;
    align-items: flex-start;
  }

  .access-header h1 {
    font-size: 20px;
  }

  .header-icon {
    width: 44px;
    height: 44px;
  }

}

</style>