<script setup>
import CatalogueManagementPanel from
  '@/components/admin/marketplace-management/CatalogueManagementPanel.vue'

import { brandManagementApi } from
  '@/services/marketplace-management/brandManagementApi'
</script>

<template>
  <CatalogueManagementPanel
    resource="brands"
    :service="brandManagementApi"
  />
</template>
