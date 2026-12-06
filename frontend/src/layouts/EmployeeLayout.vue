<script setup>
import { computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { usePlatformStore } from '@/stores/platform'
import { useEmployeeAuthStore } from '@/stores/employeeAuth'

import {
  ShieldCheck,
  LockKeyhole,
  LogOut,
  UserRound,
  Building2,
  LayoutDashboard,
  ChevronRight,
  Menu,
  X,
} from 'lucide-vue-next'

import { ref } from 'vue'

/*
|--------------------------------------------------------------------------
| IVISION Employee Portal Layout
|--------------------------------------------------------------------------
*/

const route = useRoute()
const router = useRouter()

const platform = usePlatformStore()
const employeeAuth = useEmployeeAuthStore()

const mobileMenuOpen = ref(false)
const signingOut = ref(false)

/*
|--------------------------------------------------------------------------
| Dynamic Platform Branding
|--------------------------------------------------------------------------
*/

const platformName = computed(() =>
  platform.branding.platform_name || 'IVISION'
)

const platformLogo = computed(() =>
  platform.branding.primaryLogo || null
)

const platformStyles = computed(() => ({
  ...platform.themeVariables,
}))

const authenticated = computed(() =>
  employeeAuth.isAuthenticated &&
  route.meta.employeeAuth === true
)

const pageTitle = computed(() =>
  route.meta.title || 'Employee Portal'
)

const currentYear = new Date().getFullYear()

/*
|--------------------------------------------------------------------------
| Employee Navigation
|--------------------------------------------------------------------------
|
| Additional navigation will be introduced when the corresponding
| backend permissions and employee endpoints are implemented.
|
*/

const navigation = [
  {
    label: 'Dashboard',
    icon: LayoutDashboard,
    route: 'employee.dashboard',
  },
]

/*
|--------------------------------------------------------------------------
| Load Platform Branding
|--------------------------------------------------------------------------
*/

onMounted(async () => {

  try {

    await platform.loadBranding()

  } catch {

    // Default branding remains available.

  }

})

/*
|--------------------------------------------------------------------------
| Employee Logout
|--------------------------------------------------------------------------
*/

async function logout() {

  if (signingOut.value) return

  signingOut.value = true

  try {

    const revoked = await employeeAuth.logout()

    mobileMenuOpen.value = false

    await router.replace({
      name: 'employee.login',
      query: revoked
        ? {}
        : { logout: 'unconfirmed' },
    })

  } finally {

    signingOut.value = false

  }

}

function closeMobileMenu() {

  mobileMenuOpen.value = false

}
</script>

<template>

  <div
    class="employee-portal"
    :style="platformStyles"
  >

    <!-- Employee Portal Header -->

    <header class="employee-header">

      <div class="header-left">

        <button
          v-if="authenticated"
          type="button"
          class="mobile-menu-button"
          :aria-expanded="mobileMenuOpen"
          aria-label="Toggle navigation"
          @click="mobileMenuOpen = !mobileMenuOpen"
        >
          <X
            v-if="mobileMenuOpen"
            :size="23"
          />

          <Menu
            v-else
            :size="23"
          />
        </button>

        <RouterLink
          :to="{
            name: authenticated
              ? 'employee.dashboard'
              : 'employee.login'
          }"
          class="employee-brand"
        >

          <img
            v-if="platformLogo"
            :src="platformLogo"
            :alt="platformName"
            class="brand-logo"
          />

          <template v-else>

            <ShieldCheck :size="30" />

            <strong>
              {{ platformName }}
            </strong>

          </template>

        </RouterLink>

        <div class="brand-divider"></div>

        <div class="portal-identity">

          <strong>Employee Portal</strong>

          <span>Internal Workforce Management</span>

        </div>

      </div>

      <div class="header-right">

        <div class="secure-label">

          <LockKeyhole :size="15" />

          <span>Secure Portal</span>

        </div>

        <template v-if="authenticated">

          <div class="employee-profile">

            <div class="profile-avatar">
              <UserRound :size="20" />
            </div>

            <div class="profile-details">

              <strong>
                {{ employeeAuth.employeeName }}
              </strong>

              <span>
                {{
                  employeeAuth.employee?.job_title
                  || 'IVISION Employee'
                }}
              </span>

            </div>

          </div>

          <button
            type="button"
            class="logout-button"
            :disabled="signingOut"
            @click="logout"
          >

            <LogOut :size="17" />

            <span>
              {{
                signingOut
                  ? 'Signing out...'
                  : 'Sign Out'
              }}
            </span>

          </button>

        </template>

      </div>

    </header>

    <!-- Independent Employee Workspace and Authentication -->

    <div class="employee-workspace">

      <button
        v-if="authenticated && mobileMenuOpen"
        type="button"
        class="mobile-overlay"
        aria-label="Close navigation"
        @click="closeMobileMenu"
      ></button>

      <aside
        v-if="authenticated"
        class="employee-sidebar"
        :class="{
          'sidebar-open': mobileMenuOpen
        }"
      >

        <div class="workspace-heading">

          <div class="workspace-icon">
            <Building2 :size="22" />
          </div>

          <div>

            <strong>Employee Workspace</strong>

            <span>IVISION Internal Operations</span>

          </div>

        </div>

        <div class="navigation-label">

          WORKSPACE

        </div>

        <nav aria-label="Employee navigation">

          <RouterLink
            v-for="item in navigation"
            :key="item.route"
            :to="{ name: item.route }"
            class="navigation-item"
            active-class="navigation-active"
            @click="closeMobileMenu"
          >

            <component
              :is="item.icon"
              :size="19"
            />

            <span>
              {{ item.label }}
            </span>

          </RouterLink>

        </nav>

        <div class="sidebar-security">

          <ShieldCheck :size="19" />

          <div>

            <strong>Protected Workspace</strong>

            <p>
              Access is governed by assigned roles
              and permissions.
            </p>

          </div>

        </div>

      </aside>

      <!-- Stable Employee Router Content -->

      <main
        :class="
          authenticated
            ? 'workspace-content'
            : 'authentication-content'
        "
      >

        <div
          v-if="authenticated"
          class="breadcrumb"
        >

          <span>Employee Portal</span>

          <ChevronRight :size="15" />

          <strong>
            {{ pageTitle }}
          </strong>

        </div>

        <RouterView />

      </main>

    </div>

    <!-- Employee Portal Footer -->

    <footer class="employee-footer">

      <p>

        &copy; {{ currentYear }}
        {{ platformName }}.

        {{
          platform.branding.copyright_text
          || 'All rights reserved.'
        }}

      </p>

      <p>

        Intelligent Digital Technology

        <span class="footer-separator">|</span>

        Internal Workforce Management

      </p>

    </footer>

  </div>

</template>

<style scoped>

.employee-portal {
  min-height: 100dvh;
  display: flex;
  flex-direction: column;
  background: #f5f6f9;
  color: var(--platform-text, #111827);
  font-family:
    var(--platform-font, system-ui, sans-serif);
}

/* Header */

.employee-header {
  min-height: 78px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  padding: 16px 32px;
  background: var(--platform-header, #ffffff);
  border-bottom: 1px solid #e5e7eb;
}

.header-left,
.header-right {
  display: flex;
  align-items: center;
  gap: 20px;
}

.employee-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  text-decoration: none;
  color: var(--platform-primary, #142033);
  font-size: 22px;
  letter-spacing: 1.5px;
  font-weight: 800;
}

.brand-logo {
  display: block;
  max-width: 200px;
  max-height: 54px;
  object-fit: contain;
}

.brand-divider {
  height: 34px;
  width: 1px;
  background: #e5e7eb;
}

.portal-identity {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.portal-identity strong {
  font-size: 15px;
  font-weight: 650;
}

.portal-identity span {
  font-size: 11px;
  color: #6b7280;
}

.secure-label {
  display: flex;
  align-items: center;
  gap: 7px;
  font-size: 12px;
  color: #64748b;
}

/* Employee Profile */

.employee-profile {
  display: flex;
  align-items: center;
  gap: 10px;
}

.profile-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  background: #eef2f7;
  color: #334155;
}

.profile-details {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.profile-details strong {
  font-size: 13px;
}

.profile-details span {
  font-size: 11px;
  color: #64748b;
}

.logout-button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 14px;
  background: #ffffff;
  border: 1px solid #dfe3e8;
  border-radius: 7px;
  color: #374151;
  font-size: 13px;
  cursor: pointer;
}

.logout-button:hover {
  background: #f8fafc;
}

.logout-button:disabled {
  opacity: .6;
  cursor: not-allowed;
}

/* Authentication Layout */

.authentication-content {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 48px 24px;
}

/* Authenticated Workspace */

.employee-workspace {
  display: flex;
  flex: 1;
  min-height: 0;
}

.employee-sidebar {
  width: 265px;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  padding: 24px 16px;
  background: #ffffff;
  border-right: 1px solid #e5e7eb;
}

.workspace-heading {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 4px 4px 25px;
  border-bottom: 1px solid #e5e7eb;
}

.workspace-icon {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: #eef2f7;
  color: #142033;
}

.workspace-heading strong {
  display: block;
  font-size: 13px;
}

.workspace-heading span {
  display: block;
  margin-top: 5px;
  color: #64748b;
  font-size: 10px;
}

.navigation-label {
  margin: 25px 12px 12px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1px;
  color: #94a3b8;
}

.navigation-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 13px 14px;
  margin-bottom: 5px;
  border-radius: 7px;
  color: #475569;
  text-decoration: none;
  font-size: 14px;
}

.navigation-item:hover {
  background: #f1f5f9;
}

.navigation-active {
  background: var(--platform-primary, #142033);
  color: var(--platform-button-text, #ffffff);
}

.navigation-active:hover {
  background: var(--platform-primary, #142033);
}

.sidebar-security {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-top: auto;
  padding: 16px 12px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  color: #64748b;
}

.sidebar-security strong {
  font-size: 12px;
  color: #334155;
}

.sidebar-security p {
  margin: 6px 0 0;
  font-size: 11px;
  line-height: 1.6;
}

.workspace-content {
  flex: 1;
  min-width: 0;
  padding: 30px;
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 9px;
  margin-bottom: 25px;
  color: #64748b;
  font-size: 13px;
}

.breadcrumb strong {
  color: #334155;
}

/* Footer */

.employee-footer {
  padding: 20px;
  background: var(--platform-footer, #ffffff);
  border-top: 1px solid #e5e7eb;
  text-align: center;
  color: #64748b;
  font-size: 12px;
}

.employee-footer p {
  margin: 5px 0;
}

.footer-separator {
  padding: 0 7px;
  color: #cbd5e1;
}

/* Mobile Navigation */

.mobile-menu-button,
.mobile-overlay {
  display: none;
}

button:focus-visible,
a:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 3px;
}

@media (max-width: 1000px) {

  .secure-label,
  .profile-details {
    display: none;
  }

}

@media (max-width: 768px) {

  .employee-header {
    padding: 14px 18px;
    gap: 12px;
  }

  .header-left,
  .header-right {
    gap: 12px;
  }

  .brand-logo {
    max-width: 140px;
    max-height: 42px;
  }

  .portal-identity span,
  .brand-divider,
  .employee-profile {
    display: none;
  }

  .portal-identity strong {
    font-size: 12px;
  }

  .mobile-menu-button {
    display: grid;
    place-items: center;
    padding: 7px;
    border: 0;
    background: transparent;
    color: #334155;
    cursor: pointer;
  }

  .employee-sidebar {
    display: none;
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 100;
    width: 265px;
    box-sizing: border-box;
  }

  .sidebar-open {
    display: flex;
  }

  .mobile-overlay {
    display: block;
    position: fixed;
    inset: 0;
    z-index: 99;
    border: 0;
    background: rgba(15, 23, 42, .45);
  }

  .workspace-content {
    padding: 20px 16px;
  }

  .authentication-content {
    padding: 30px 16px;
  }

  .logout-button span {
    display: none;
  }

}

</style>