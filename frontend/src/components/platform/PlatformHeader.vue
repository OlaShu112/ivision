
<script setup>
import DomainNavigation from '@/modules/domains/components/DomainNavigation.vue'

import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { Menu, X, ArrowUpRight } from 'lucide-vue-next'
import { usePlatformStore } from '@/stores/platform'

const route = useRoute()
const platform = usePlatformStore()

const mobileOpen = ref(false)
const imageFailed = ref(false)

/*
|--------------------------------------------------------------------------
| Dynamic Platform Branding
|--------------------------------------------------------------------------
*/

const platformName = computed(() => {
  return platform.branding.platform_name || 'IVISION'
})

const logoUrl = computed(() => {
  return (
    platform.branding.lightLogo ||
    platform.branding.primaryLogo ||
    null
  )
})

const fallbackLetter = computed(() => {
  return platformName.value.charAt(0).toUpperCase()
})

/*
|--------------------------------------------------------------------------
| Reset Image Error When Logo Changes
|--------------------------------------------------------------------------
*/

watch(logoUrl, () => {
  imageFailed.value = false
})

/*
|--------------------------------------------------------------------------
| Close Mobile Navigation When Route Changes
|--------------------------------------------------------------------------
*/

watch(() => route.fullPath, () => {
  mobileOpen.value = false
})

/*
|--------------------------------------------------------------------------
| Close Mobile Navigation
|--------------------------------------------------------------------------
|
| Also closes the mobile menu when a visitor selects the current
| navigation link without triggering a route change.
|
*/

function closeMobileNavigation() {
  mobileOpen.value = false
}
</script>

<template>
  <header class="iv-header">
    <div class="iv-header-inner">

      <!-- Dynamic Platform Logo -->

      <RouterLink
        to="/"
        class="iv-logo"
        :aria-label="`${platformName} homepage`"
        @click="closeMobileNavigation"
      >

        <img
          v-if="logoUrl && !imageFailed"
          :src="logoUrl"
          :alt="`${platformName} logo`"
          class="iv-logo-image"
          @error="imageFailed = true"
        />

        <span
          v-else
          class="iv-symbol"
          aria-hidden="true"
        >
          {{ fallbackLetter }}
        </span>

        <span class="iv-logo-name">
          {{ platformName }}
        </span>

      </RouterLink>

      <!-- Mobile Navigation Toggle -->

      <button
        class="iv-menu-toggle"
        type="button"
        :aria-expanded="mobileOpen"
        aria-controls="iv-navigation"
        :aria-label="mobileOpen ? 'Close navigation' : 'Open navigation'"
        @click="mobileOpen = !mobileOpen"
      >
        <X v-if="mobileOpen" />
        <Menu v-else />
      </button>

      <!-- Main Navigation -->

      <nav
        id="iv-navigation"
        class="iv-navigation"
        :class="{ 'is-open': mobileOpen }"
        aria-label="Main navigation"
        @keydown.esc="closeMobileNavigation"
      >

        <!-- Existing Platform Features -->

        <RouterLink
          to="/#features"
          @click="closeMobileNavigation"
        >
          Features
        </RouterLink>

        <!-- Existing Business Solutions -->

        <RouterLink
          to="/#solutions"
          @click="closeMobileNavigation"
        >
          Solutions
        </RouterLink>

        <!-- Website Solutions and Capabilities -->

        <RouterLink
          to="/#website-solutions"
          @click="closeMobileNavigation"
        >
          Website Solutions
        </RouterLink>

        <!-- Website Template Collection -->

        <RouterLink
          to="/#templates"
          @click="closeMobileNavigation"
        >
          Templates
        </RouterLink>


        <!-- IVISION Domains -->

        <DomainNavigation
          @navigate="closeMobileNavigation"
        />

        <!-- Existing Subscription Pricing -->


        <RouterLink
          to="/#pricing"
          @click="closeMobileNavigation"
        >
          Pricing
        </RouterLink>

        <!-- Existing About IVISION -->

        <RouterLink
          to="/#about"
          @click="closeMobileNavigation"
        >
          About Us
        </RouterLink>

        <!-- Existing Navigation Actions -->

        <div class="iv-actions">

          <RouterLink
            to="/seller/login"
            @click="closeMobileNavigation"
          >
            Sign In
          </RouterLink>

          <RouterLink
            to="/business/register"
            class="iv-button"
            @click="closeMobileNavigation"
          >
            Get Started
            <ArrowUpRight :size="17" />
          </RouterLink>

        </div>

      </nav>

    </div>
  </header>
</template>

<style scoped>

/*
|--------------------------------------------------------------------------
| Platform Header
|--------------------------------------------------------------------------
*/

.iv-header {
  background: #fff;
  border-bottom: 1px solid #e7eaf0;
  position: sticky;
  top: 0;
  z-index: 100;
}

.iv-header-inner {
  max-width: 1440px;
  margin: auto;
  padding: 18px 40px;
  display: flex;
  align-items: center;
  gap: 60px;
}

/*
|--------------------------------------------------------------------------
| Platform Logo
|--------------------------------------------------------------------------
*/

.iv-logo {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #142033;
  font-size: 26px;
  font-weight: 800;
  letter-spacing: 1px;
  text-decoration: none;
  flex-shrink: 0;
}

.iv-logo-image {
  display: block;
  width: 42px;
  height: 42px;
  object-fit: contain;
  flex-shrink: 0;
  background: transparent;
}

.iv-logo-name {
  white-space: nowrap;
  line-height: 1;
}

.iv-symbol {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 9px;
  background: #142033;
  color: #fff;
  flex-shrink: 0;
}

/*
|--------------------------------------------------------------------------
| Main Navigation
|--------------------------------------------------------------------------
*/

.iv-navigation {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 30px;
}

.iv-navigation a {
  font-size: 14px;
  font-weight: 500;
  text-decoration: none;
  color: #344054;
  white-space: nowrap;
}

.iv-navigation a:hover {
  color: #315fc5;
}

/*
|--------------------------------------------------------------------------
| Navigation Actions
|--------------------------------------------------------------------------
*/

.iv-actions {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 25px;
}

.iv-navigation .iv-button {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #142033;
  color: #fff;
  padding: 13px 21px;
  border-radius: 7px;
}

.iv-navigation .iv-button:hover {
  background: #25364f;
  color: #fff;
}

.iv-navigation .iv-button svg {
  flex-shrink: 0;
}

/*
|--------------------------------------------------------------------------
| Mobile Navigation
|--------------------------------------------------------------------------
*/

.iv-menu-toggle {
  display: none;
  border: 0;
  background: transparent;
  cursor: pointer;
}

/*
|--------------------------------------------------------------------------
| Navigation Accessibility
|--------------------------------------------------------------------------
*/

.iv-logo:focus-visible,
.iv-navigation a:focus-visible,
.iv-menu-toggle:focus-visible {
  outline: 3px solid #315fc5;
  outline-offset: 4px;
  border-radius: 5px;
}

.iv-menu-toggle {
  color: #142033;
  padding: 8px;
  border-radius: 6px;
}

.iv-menu-toggle:hover {
  background: #f2f4f7;
}

/*
|--------------------------------------------------------------------------
| Additional Desktop Responsiveness
|--------------------------------------------------------------------------
|
| Accommodates the additional website solutions and template
| navigation links without overcrowding the platform header.
|
*/

@media (max-width: 1300px) {
  .iv-header-inner {
    gap: 30px;
    padding: 18px 30px;
  }

  .iv-navigation {
    gap: 20px;
  }

  .iv-actions {
    gap: 18px;
  }

  .iv-navigation .iv-button {
    padding: 12px 17px;
  }
}

/*
|--------------------------------------------------------------------------
| Tablet Navigation
|--------------------------------------------------------------------------
*/

@media (max-width: 1250px) {
  .iv-header-inner {
    padding: 16px 22px;
    justify-content: space-between;
  }

  .iv-menu-toggle {
    display: block;
  }

  .iv-navigation {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    padding: 25px;
    background: white;
    border-bottom: 1px solid #ddd;
    align-items: stretch;
    flex-direction: column;
    gap: 20px;
    max-height: calc(100dvh - 85px);
    overflow-y: auto;
    box-shadow: 0 15px 30px rgba(20, 32, 51, .08);
  }

  .iv-navigation.is-open {
    display: flex;
  }

  .iv-actions {
    margin-left: 0;
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
    padding-top: 20px;
    border-top: 1px solid #e7eaf0;
  }

  .iv-navigation .iv-button {
    justify-content: center;
  }
}

/*
|--------------------------------------------------------------------------
| Existing Responsive Design
|--------------------------------------------------------------------------
*/

@media (max-width: 1000px) {
  .iv-header-inner {
    padding: 16px 22px;
    justify-content: space-between;
  }

  .iv-menu-toggle {
    display: block;
  }

  .iv-navigation {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    padding: 25px;
    background: white;
    border-bottom: 1px solid #ddd;
    align-items: stretch;
    flex-direction: column;
  }

  .iv-navigation.is-open {
    display: flex;
  }

  .iv-actions {
    margin-left: 0;
    flex-direction: column;
    align-items: stretch;
  }
}

@media (max-width: 480px) {
  .iv-logo {
    font-size: 22px;
    gap: 8px;
  }

  .iv-logo-image {
    width: 36px;
    height: 36px;
  }

  .iv-header-inner {
    padding: 14px 18px;
    gap: 20px;
  }

  .iv-navigation {
    padding: 22px 18px;
  }

  .iv-navigation a {
    font-size: 14px;
  }

  .iv-navigation .iv-button {
    padding: 14px 18px;
  }
}

</style>
