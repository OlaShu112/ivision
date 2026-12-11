<script setup>
import { ref, computed } from 'vue'
import { Globe, EyeOff } from 'lucide-vue-next'
import { api } from '@/api/http'

const props = defineProps({
  extension: {
    type: Object,
    required: true,
  },

  permissions: {
    type: Array,
    default: () => [],
  },
})

const emit = defineEmits(['updated'])

const busy = ref(false)
const error = ref('')

const allowed = computed(() =>
  props.permissions.includes('domains.extensions.manage') &&
  props.permissions.includes('domains.pricing.activate')
)

const published = computed(() =>
  props.extension.is_active &&
  props.extension.registration_enabled
)

async function changePublication() {
  if (!allowed.value || busy.value) return

  const publish = !published.value

  if (!window.confirm(
    publish
      ? `Publish .${props.extension.extension} for customer registrations?`
      : `Unpublish .${props.extension.extension} from the marketplace?`
  )) {
    return
  }

  busy.value = true
  error.value = ''

  try {
    const response = await api(
      `/admin/domains/extensions/${props.extension.id}/publication`,
      {
        method: 'PUT',
        body: {
          published: publish,
          confirmed: true,
        },
      }
    )

    emit('updated', response.data)
  } catch (exception) {
    error.value = exception.message
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div v-if="allowed" class="publication-control">

    <button
      type="button"
      :class="published ? 'secondary-button' : 'primary-button'"
      :disabled="busy"
      @click="changePublication"
    >
      <EyeOff v-if="published" :size="15" />
      <Globe v-else :size="15" />

      {{
        busy
          ? 'Updating...'
          : published
            ? 'Unpublish'
            : 'Publish'
      }}
    </button>

    <small v-if="error" class="error" role="alert">
      {{ error }}
    </small>

  </div>
</template>

<style scoped>
.publication-control {
  display: grid;
  gap: 6px;
}

.error {
  color: #b91c1c;
  max-width: 280px;
}
</style>
