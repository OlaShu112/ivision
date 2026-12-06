<script setup>
import CatalogueManagementPanel from
  '@/components/admin/marketplace-management/CatalogueManagementPanel.vue'

import { productCategoryApi } from
  '@/services/marketplace-management/productCategoryApi'
</script>

<template>
  <CatalogueManagementPanel
    resource="categories"
    :service="productCategoryApi"
  />
</template>
