<script setup>
import { Globe } from 'lucide-vue-next'

import InternationalNavigation
  from '../components/admin/international/InternationalNavigation.vue'
</script>

<template>
  <section class="international-layout">
    <div class="international-breadcrumb">
      Administration / International
    </div>

    <header class="international-header">
      <div class="international-heading">
        <div class="heading-icon">
          <Globe :size="25" />
        </div>

        <div>
          <h1>International Management</h1>

          <p>
            Manage global markets, currencies,
            exchange rates and regional configuration.
          </p>
        </div>
      </div>
    </header>

    <InternationalNavigation />

    <main class="international-content">
      <RouterView />
    </main>
  </section>
</template>

<style scoped>
.international-layout {
  width: 100%;
  min-width: 0;
  color: #172033;
}

.international-breadcrumb {
  font-size: 12px;
  color: #64748b;
  margin-bottom: 20px;
}

.international-header {
  margin-bottom: 25px;
}

.international-heading {
  display: flex;
  align-items: center;
  gap: 15px;
}

.heading-icon {
  width: 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #172033;
  color: #ffffff;
  border-radius: 10px;
  flex-shrink: 0;
}

.international-heading h1 {
  font-size: 25px;
  font-weight: 650;
  margin: 0 0 6px;
  letter-spacing: -0.5px;
}

.international-heading p {
  font-size: 13px;
  color: #64748b;
  line-height: 1.6;
  margin: 0;
}

.international-content {
  padding-top: 25px;
}

@media (max-width: 640px) {
  .international-heading {
    align-items: flex-start;
  }

  .international-heading h1 {
    font-size: 21px;
  }
}
</style>