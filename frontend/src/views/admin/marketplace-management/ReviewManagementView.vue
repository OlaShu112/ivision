<script setup>
import CommerceDirectory from '@/components/admin/marketplace-management/commerce/CommerceDirectory.vue'

const columns = [
  {
    "key": "moderation_status",
    "label": "Moderation Status",
    "type": "status"
  },

  {
    "key": "id",
    "label": "Review ID"
  },
  {
    "key": "product_id",
    "label": "Product ID"
  },
  {
    "key": "user_id",
    "label": "Customer ID"
  },
  {
    "key": "rating",
    "label": "Rating / 5"
  },
  {
    "key": "title",
    "label": "Review Title"
  },
  {
    "key": "created_at",
    "label": "Submitted At",
    "type": "date"
  }
]

const statuses = []
</script>

<template>
  <CommerceDirectory
    module="reviews"
    title="Reviews and Ratings"
    description="Monitor customer feedback and product ratings."
    :columns="columns"
    :statuses="statuses"
    :searchable="true"
  />
</template>
