<script setup>
import CommerceDirectory from '@/components/admin/marketplace-management/commerce/CommerceDirectory.vue'

const columns = [
  {
    "key": "id",
    "label": "ID"
  },
  {
    "key": "product_id",
    "label": "Product ID"
  },
  {
    "key": "sku",
    "label": "SKU"
  },
  {
    "key": "size_label",
    "label": "Variant"
  },
  {
    "key": "price",
    "label": "Current Price",
    "type": "money"
  },
  {
    "key": "stock",
    "label": "Stock"
  },
  {
    "key": "updated_at",
    "label": "Last Updated",
    "type": "date"
  }
]

const statuses = []
</script>

<template>
  <CommerceDirectory
    module="pricing"
    title="Pricing Management"
    description="Monitor product variant prices across the marketplace."
    :columns="columns"
    :statuses="statuses"
    :searchable="true"
  />
</template>
