<script setup>
import { computed } from 'vue'

const props = defineProps({
  store: {
    type: Object,
    required: true
  }
})

const websiteTypes = {
  ecommerce: 'E-commerce',
  corporate: 'Corporate',
  services: 'Services',
  portfolio: 'Portfolio'
}

const templates = {
  'ivision-classic': 'IVISION Classic',
  'ivision-luxe': 'IVISION Luxe',
  'ivision-corporate': 'IVISION Corporate',
  'ivision-services': 'IVISION Services',
  'ivision-studio': 'IVISION Studio',
  'ivision-portfolio': 'IVISION Portfolio'
}

const websiteType = computed(() =>
  websiteTypes[props.store.website_type] ||
  'Not specified'
)

const templateName = computed(() =>
  templates[props.store.preferred_template] ||
  props.store.preferred_template ||
  'Not selected'
)
</script>

<template>
  <div class="business-website-selection">
    <span class="website-type">
      {{ websiteType }}
    </span>

    <span class="website-template">
      {{ templateName }}
    </span>
  </div>
</template>

<style scoped>
.business-website-selection {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 5px;
}

.website-type {
  font-size: 13px;
  font-weight: 600;
  color: #334155;
  background: #f1f5f9;
  padding: 4px 9px;
  border-radius: 5px;
}

.website-template {
  font-size: 12px;
  color: #64748b;
  line-height: 1.5;
}
</style>
