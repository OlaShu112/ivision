<script setup>
import { useRoute } from 'vue-router'

import {
  ShieldAlert,
  ArrowLeft,
  LayoutDashboard,
} from 'lucide-vue-next'

const route = useRoute()
</script>

<template>
  <section class="admin-not-found">

    <div class="error-card">

      <div class="error-icon">

        <ShieldAlert :size="38" />

      </div>

      <span class="eyebrow">
        IVISION PLATFORM ADMINISTRATION
      </span>

      <div class="error-code">404</div>

      <h1>Administration Page Not Found</h1>

      <p>
        The requested administration page does not exist
        or has not yet been implemented.
      </p>

      <div class="requested-path">

        {{ route.path }}

      </div>

      <div class="actions">

        <RouterLink
          to="/admin"
          class="primary"
        >

          <LayoutDashboard :size="17" />

          Administration Dashboard

        </RouterLink>

        <RouterLink
          to="/admin/access/overview"
          class="secondary"
        >

          <ArrowLeft :size="17" />

          Access Overview

        </RouterLink>

      </div>

    </div>

  </section>
</template>

<style scoped>
.admin-not-found {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 65vh;
  padding: 25px;
  color: #172033;
}

.error-card {
  width: 100%;
  max-width: 650px;
  padding: 50px 30px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 15px;
  text-align: center;
}

.error-icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 80px;
  height: 80px;
  margin: 0 auto 25px;
  border-radius: 18px;
  background: #f1f5f9;
  color: #475569;
}

.eyebrow {
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 1.5px;
  color: #64748b;
}

.error-code {
  font-size: 76px;
  font-weight: 750;
  letter-spacing: -4px;
  margin-top: 12px;
}

h1 {
  font-size: 24px;
  margin: 10px 0;
}

p {
  color: #64748b;
  font-size: 14px;
  line-height: 1.7;
}

.requested-path {
  margin: 25px 0;
  padding: 13px;
  background: #f8fafc;
  border-radius: 7px;
  color: #64748b;
  font-size: 12px;
  overflow-wrap: anywhere;
}

.actions {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 12px;
}

.actions a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 12px 16px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 600;
  text-decoration: none;
}

.primary {
  background: #111827;
  color: #ffffff;
}

.secondary {
  background: #ffffff;
  color: #172033;
  border: 1px solid #cbd5e1;
}
</style>