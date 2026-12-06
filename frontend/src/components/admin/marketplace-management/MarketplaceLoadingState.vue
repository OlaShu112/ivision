<script setup>
import { LoaderCircle } from 'lucide-vue-next'

defineProps({
  message: {
    type: String,
    default: 'Loading marketplace information...',
  },
})
</script>

<template>
  <div class="loading-state" role="status">

    <LoaderCircle
      :size="28"
      class="loading-icon"
      aria-hidden="true"
    />

    <p>{{ message }}</p>

  </div>
</template>

<style scoped>
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 14px;
  padding: 45px 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  color: #64748b;
}

.loading-state p {
  margin: 0;
  font-size: 13px;
}

.loading-icon {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .loading-icon {
    animation: none;
  }
}
</style>
