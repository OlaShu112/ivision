<script setup>
import CommerceDirectory from '@/components/admin/marketplace-management/commerce/CommerceDirectory.vue'

const columns = [
  {
    "key": "reference",
    "label": "Refund Reference"
  },
  {
    "key": "order_id",
    "label": "Order ID"
  },
  {
    "key": "store_id",
    "label": "Storefront ID"
  },
  {
    "key": "amount_minor",
    "label": "Amount (Minor Units)"
  },
  {
    "key": "currency",
    "label": "Currency"
  },
  {
    "key": "type",
    "label": "Refund Type",
    "type": "status"
  },
  {
    "key": "status",
    "label": "Status",
    "type": "status"
  },
  {
    "key": "requested_at",
    "label": "Requested At",
    "type": "date"
  }
]

const statuses = ["requested", "submitting", "pending", "requires_action", "succeeded", "failed", "cancelled", "reconciliation_required"]
</script>

<template>
  <CommerceDirectory
    module="refunds"
    title="Refund Management"
    description="Monitor refund requests and verified financial outcomes."
    :columns="columns"
    :statuses="statuses"
    :searchable="true"
  />
</template>
