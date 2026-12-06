<script setup>
import { ref, computed, watch } from 'vue'
import ProductVariantEditor from './ProductVariantEditor.vue'

const props = defineProps({
  product: {
    type: Object,
    default: null,
  },
  options: {
    type: Object,
    default: () => ({}),
  },
  saving: Boolean,
})

const emit = defineEmits(['submit'])

const editing = computed(() => Boolean(props.product))

const form = ref({
  store_id: '',
  category_id: '',
  name: '',
  description: '',
  weight_kg: '',
  variants: [
    {
      sku: '',
      size_label: '',
      price: '',
      stock: 0,
      low_stock_threshold: 5,
    },
  ],
})

const attributes = ref([])
const localError = ref('')

watch(
  () => props.product,
  product => {
    if (!product) return

    form.value = {
      store_id: product.store_id,
      category_id: product.category_id,
      name: product.name || '',
      description: product.description || '',
      weight_kg: product.weight_kg ?? '',
      variants: product.variants || [],
    }

    attributes.value = Object.entries(
      product.attributes || {}
    ).map(([key, value]) => ({
      key,
      value: String(value ?? ''),
    }))
  },
  { immediate: true }
)

const storefronts = computed(() =>
  (props.options.storefronts || []).filter(
    store => store.status === 'active'
  )
)

const selectedStore = computed(() =>
  (props.options.storefronts || []).find(
    store => Number(store.id) === Number(form.value.store_id)
  )
)

const categories = computed(() => {
  const store = selectedStore.value

  if (!store) return []

  return (props.options.categories || []).filter(category =>
    store.business_category_id != null
      ? Number(category.business_category_id) ===
        Number(store.business_category_id)
      : category.type === store.type
  )
})

function addAttribute() {
  if (attributes.value.length >= 50) return

  attributes.value.push({
    key: '',
    value: '',
  })
}

function submit() {
  localError.value = ''

  const entries = attributes.value
    .filter(item => item.key.trim())
    .map(item => [
      item.key.trim(),
      item.value.trim(),
    ])

  if (
    new Set(entries.map(item => item[0])).size !==
    entries.length
  ) {
    localError.value = 'Attribute names must be unique.'
    return
  }

  const payload = {
    name: form.value.name.trim(),
    description: form.value.description || null,
    category_id: Number(form.value.category_id),
    weight_kg: form.value.weight_kg === ''
      ? null
      : Number(form.value.weight_kg),
    attributes: Object.fromEntries(entries),
  }

  if (editing.value) {
    payload.approval_version = props.product.approval_version
  } else {
    payload.store_id = Number(form.value.store_id)

    payload.variants = form.value.variants.map(variant => ({
      sku: variant.sku.trim().toUpperCase(),
      size_label: variant.size_label.trim(),
      price: Number(variant.price),
      stock: Number(variant.stock),
      low_stock_threshold: Number(
        variant.low_stock_threshold ?? 5
      ),
    }))
  }

  emit('submit', payload)
}
</script>

<template>
  <form @submit.prevent="submit" class="product-page">

    <div v-if="localError" class="pm-error">
      {{ localError }}
    </div>

    <section class="pm-card">
      <h3>Storefront Information</h3>
      <p>Assign the product to its business and industry.</p>

      <div class="pm-grid">

        <label>
          Storefront
          <select
            v-model="form.store_id"
            required
            :disabled="editing || saving"
            @change="form.category_id = ''"
          >
            <option value="">Select storefront</option>

            <option
              v-for="store in editing
                ? options.storefronts || []
                : storefronts"
              :key="store.id"
              :value="store.id"
            >
              {{ store.name }}
            </option>
          </select>
        </label>

        <label>
          Product category
          <select
            v-model="form.category_id"
            required
            :disabled="!form.store_id || saving"
          >
            <option value="">Select category</option>

            <option
              v-for="category in categories"
              :key="category.id"
              :value="category.id"
            >
              {{ category.name }}
            </option>
          </select>
        </label>

      </div>

      <p v-if="form.store_id && !categories.length">
        No compatible product categories are available.
        Create a category for this industry first.
      </p>

    </section>

    <section class="pm-card">
      <h3>General Product Information</h3>
      <p>Provide the product's name and description.</p>

      <div class="pm-grid">

        <label class="pm-full">
          Product name
          <input
            v-model.trim="form.name"
            required
            minlength="2"
            maxlength="160"
            :disabled="saving"
          />
        </label>

        <label class="pm-full">
          Description
          <textarea
            v-model="form.description"
            rows="5"
            maxlength="5000"
            :disabled="saving"
          />
        </label>

        <label>
          Weight (kg)
          <input
            v-model="form.weight_kg"
            type="number"
            min="0"
            max="99999"
            step="0.001"
            :disabled="saving"
          />
        </label>

      </div>
    </section>

    <section class="pm-card">

      <div class="pm-section-header">
        <div>
          <h3>Dynamic Product Attributes</h3>
          <p>Add industry-specific product specifications.</p>
        </div>

        <button
          type="button"
          class="pm-button"
          :disabled="saving || attributes.length >= 50"
          @click="addAttribute"
        >
          + Add Attribute
        </button>
      </div>

      <div
        v-for="(attribute, index) in attributes"
        :key="index"
        class="pm-grid"
        style="margin-top: 14px"
      >
        <label>
          Attribute name
          <input
            v-model="attribute.key"
            required
            maxlength="100"
            placeholder="Material, colour, manufacturer"
            :disabled="saving"
          />
        </label>

        <label>
          Attribute value
          <input
            v-model="attribute.value"
            maxlength="500"
            placeholder="Cotton, black, stainless steel"
            :disabled="saving"
          />
        </label>

        <div class="pm-full">
          <button
            type="button"
            class="pm-button pm-danger"
            :disabled="saving"
            @click="attributes.splice(index, 1)"
          >
            Remove Attribute
          </button>
        </div>
      </div>

      <p v-if="!attributes.length">
        No additional product attributes configured.
      </p>

    </section>

    <section v-if="!editing" class="pm-card">
      <ProductVariantEditor
        v-model="form.variants"
        :disabled="saving"
      />
    </section>

    <div v-else class="pm-notice">
      Existing variant prices and stock quantities will be managed
      through the dedicated Pricing and Inventory modules.
    </div>

    <div class="pm-actions">

      <RouterLink
        class="pm-button"
        :to="{ name: 'admin.marketplace.products.index' }"
      >
        Cancel
      </RouterLink>

      <button
        type="submit"
        class="pm-button pm-primary"
        :disabled="saving"
      >
        {{
          saving
            ? 'Saving...'
            : editing
              ? 'Save Changes'
              : 'Create Product'
        }}
      </button>

    </div>

  </form>
</template>
