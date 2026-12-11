<script setup>
import { ref } from 'vue'
import { RefreshCw } from 'lucide-vue-next'

import {
  domainCatalogueOperationsApi,
} from '@/services/domain-management/domainAdminApi'

const emit = defineEmits(['synchronised'])

const busy = ref(false)
const error = ref('')
const result = ref(null)

async function synchronise() {
  if (busy.value) return

  if (!window.confirm(
    'Synchronise domain extensions from the active registrar?'
  )) return

  busy.value = true
  error.value = ''
  result.value = null

  try {
    const response =
      await domainCatalogueOperationsApi
        .synchroniseExtensions()

    result.value = response.data

    emit('synchronised')
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <article class="admin-panel">

    <div class="panel-heading">
      <h2>Registrar Catalogue Synchronisation</h2>
    </div>

    <p class="page-description">
      Retrieve supported domain extensions from Namecheap.
      New extensions remain inactive until approved.
    </p>

    <button
      class="primary-button"
      :disabled="busy"
      @click="synchronise"
    >
      <RefreshCw :size="17" />

      {{
        busy
          ? 'Synchronising...'
          : 'Synchronise Extensions'
      }}
    </button>

    <p v-if="error" role="alert" class="error">
      {{ error }}
    </p>

    <div v-if="result" class="sync-results">
      <div>
        <span>Environment</span>
        <strong>{{ result.environment }}</strong>
      </div>

      <div>
        <span>Extensions received</span>
        <strong>{{ result.received }}</strong>
      </div>

      <div>
        <span>New extensions</span>
        <strong>{{ result.created }}</strong>
      </div>

      <div>
        <span>Updated extensions</span>
        <strong>{{ result.updated }}</strong>
      </div>
    </div>

  </article>
</template>

<style scoped>
.primary-button {
  margin-top: 18px;
}

.sync-results {
  display: grid;
  grid-template-columns: repeat(
    auto-fit,
    minmax(140px, 1fr)
  );
  gap: 14px;
  margin-top: 22px;
}

.sync-results > div {
  border: 1px solid #e2e8f0;
  padding: 16px;
  border-radius: 8px;
}

.sync-results span {
  display: block;
  color: #64748b;
  font-size: 12px;
}

.sync-results strong {
  display: block;
  margin-top: 8px;
  font-size: 22px;
  text-transform: capitalize;
}

.error {
  color: #b91c1c;
  margin-top: 15px;
}
</style>
