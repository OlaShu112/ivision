<script setup>
import CommerceDirectory from '@/components/admin/marketplace-management/commerce/CommerceDirectory.vue'

const columns = [
  {
    "key": "number",
    "label": "Order Number"
  },
  {
    "key": "store_id",
    "label": "Storefront ID"
  },
  {
    "key": "status",
    "label": "Order Status",
    "type": "status"
  },
  {
    "key": "payment_status",
    "label": "Payment",
    "type": "status"
  },
  {
    "key": "total",
    "label": "Order Total",
    "type": "money"
  },
  {
    "key": "tracking_number",
    "label": "Tracking"
  },
  {
    "key": "created_at",
    "label": "Order Date",
    "type": "date"
  }
]

const statuses = ["pending", "paid", "processing", "shipped", "delivered", "cancelled", "refunded"]
</script>

<template>
  <CommerceDirectory
    module="orders"
    title="Order Management"
    description="Monitor marketplace orders, payments and fulfilment."
    :columns="columns"
    :statuses="statuses"
    :searchable="true"
  />
</template>
