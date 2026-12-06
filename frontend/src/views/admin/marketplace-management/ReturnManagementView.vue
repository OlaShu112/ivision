<script setup>
import CommerceDirectory from '@/components/admin/marketplace-management/commerce/CommerceDirectory.vue'

const columns = [
  {
    "key": "id",
    "label": "Return ID"
  },
  {
    "key": "order_id",
    "label": "Order ID"
  },
  {
    "key": "status",
    "label": "Return Status",
    "type": "status"
  },
  {
    "key": "created_at",
    "label": "Requested At",
    "type": "date"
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
    module="returns"
    title="Returns Management"
    description="Monitor product return requests and their recorded status."
    :columns="columns"
    :statuses="statuses"
    :searchable="false"
  />
</template>
