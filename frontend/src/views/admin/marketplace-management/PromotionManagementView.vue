<script setup>
import CommerceDirectory from '@/components/admin/marketplace-management/commerce/CommerceDirectory.vue'

const columns = [
  {
    "key": "code",
    "label": "Coupon Code"
  },
  {
    "key": "type",
    "label": "Discount Type",
    "type": "status"
  },
  {
    "key": "value",
    "label": "Discount Value"
  },
  {
    "key": "min_subtotal",
    "label": "Minimum Spend",
    "type": "money"
  },
  {
    "key": "usage_limit",
    "label": "Usage Limit"
  },
  {
    "key": "used_count",
    "label": "Times Used"
  },
  {
    "key": "expires_at",
    "label": "Expiry Date",
    "type": "date"
  },
  {
    "key": "is_active",
    "label": "Status",
    "type": "boolean"
  }
]

const statuses = []
</script>

<template>
  <CommerceDirectory
    module="promotions"
    title="Promotions and Discounts"
    description="Monitor marketplace coupons, discount values and usage."
    :columns="columns"
    :statuses="statuses"
    :searchable="true"
  />
</template>
