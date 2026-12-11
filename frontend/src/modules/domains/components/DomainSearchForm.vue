<script setup>
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { Search } from 'lucide-vue-next'

import {
  normaliseDomain,
  isValidDomainSearch,
} from '../utils/domainValidation'

const props = defineProps({
  initialValue: {
    type: String,
    default: '',
  },
})

const router = useRouter()
const query = ref(props.initialValue)
const error = ref('')

watch(() => props.initialValue, value => {
  query.value = value
  error.value = ''
})

function search() {
  error.value = ''
  const domain = normaliseDomain(query.value)

  if (!isValidDomainSearch(domain)) {
    error.value = 'Enter a valid domain name, such as mybusiness.com.'
    return
  }

  router.push({
    name: 'platform-domain-search',
    query: { q: domain },
  })
}
</script>

<template>
  <form class="domain-search-form" @submit.prevent="search">
    <div class="domain-search-input">
      <Search :size="23" />

      <input
        v-model="query"
        type="text"
        maxlength="253"
        aria-label="Domain name"
        placeholder="Find your new domain name"
        autocomplete="off"
        spellcheck="false"
        @input="error = ''"
      />

      <button type="submit" class="domain-button">
        Search
      </button>
    </div>

    <p v-if="error" class="domain-error" role="alert">
      {{ error }}
    </p>
  </form>
</template>
