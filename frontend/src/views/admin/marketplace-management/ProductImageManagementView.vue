<script setup>
import {
  ref,
  reactive,
  computed,
  onMounted,
  onBeforeUnmount,
} from 'vue'

import { productCatalogueApi } from
  '@/services/marketplace-management/productCatalogueApi'

import {
  RefreshCw,
  ImagePlus,
  Images,
  Star,
  Trash2,
  ArrowLeft,
  Search,
} from 'lucide-vue-next'

import { productImageApi } from
  '@/services/marketplace-management/productImageApi'

import '@/components/admin/marketplace-management/catalogue-directory.css'

const loading = ref(false)
const saving = ref(false)
const error = ref('')
const statistics = ref({})
const records = ref([])
const gallery = ref(null)
const productId = ref('')
const selectedFiles = ref([])
const fileInput = ref(null)

const productOptions = ref([])
const storefrontOptions = ref([])
const productSearch = ref('')
const selectedStore = ref('')
const productLoading = ref(false)
const productError = ref('')
const uploadProgress = ref('')
const uploadSuccess = ref('')

let productRequestVersion = 0

const selectedProduct = computed(() =>
  productOptions.value.find(
    product => Number(product.id) === Number(productId.value)
  )
)

async function loadStorefronts() {
  try {
    const result = unwrap(
      await productCatalogueApi.options()
    )

    storefrontOptions.value = result.storefronts || []

  } catch (exception) {
    productError.value = message(exception)
  }
}

async function loadProducts() {
  const version = ++productRequestVersion

  productLoading.value = true
  productError.value = ''

  try {
    const result = unwrap(
      await productCatalogueApi.index({
        search: productSearch.value.trim(),
        store_id: selectedStore.value,
        per_page: 100,
        sort_by: 'name',
        sort_direction: 'asc',
      })
    )

    if (version !== productRequestVersion) return

    productOptions.value = result.products || []

    if (!selectedProduct.value) {
      productId.value = ''
    }

  } catch (exception) {
    if (version !== productRequestVersion) return

    productOptions.value = []
    productError.value = message(exception)

  } finally {
    if (version === productRequestVersion) {
      productLoading.value = false
    }
  }
}

function clearFiles() {
  selectedFiles.value.forEach(item => {
    URL.revokeObjectURL(item.preview)
  })

  selectedFiles.value = []

  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

function removeSelectedFile(index) {
  if (saving.value) return

  const item = selectedFiles.value[index]

  if (item) {
    URL.revokeObjectURL(item.preview)
  }

  selectedFiles.value.splice(index, 1)

  if (fileInput.value) {
    fileInput.value.value = ''
  }
}

function closeGallery() {
  if (saving.value) return

  clearFiles()
  gallery.value = null
  uploadSuccess.value = ''
  uploadProgress.value = ''
}

onBeforeUnmount(clearFiles)

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
})

const filters = reactive({
  search: '',
  page: 1,
  per_page: 25,
})

const uploadForm = reactive({
  alt_text: '',
  is_primary: false,
})

const statItems = [
  ['total_images', 'Total Gallery Images'],
  ['primary_images', 'Primary Images'],
  ['products_with_images', 'Products with Galleries'],
  ['products_without_gallery', 'Products without Galleries'],
]

function unwrap(response) {
  const body = response?.success === true
    ? response
    : response?.data

  if (body?.success !== true) {
    throw new Error(body?.message || 'Invalid API response.')
  }

  return body.data
}

function message(exception) {
  const data = exception?.response?.data

  return Object.values(data?.errors || {}).flat()[0]
    || data?.message
    || exception?.message
    || 'Unable to complete the request.'
}

function number(value) {
  return value == null
    ? '—'
    : new Intl.NumberFormat('en-GB').format(value)
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const [stats, directory] = await Promise.all([
      productImageApi.statistics(),
      productImageApi.index(filters),
    ])

    statistics.value = unwrap(stats)

    const result = unwrap(directory)

    records.value = result.records || []
    pagination.value = result.pagination

  } catch (exception) {
    error.value = message(exception)
  } finally {
    loading.value = false
  }
}

async function openGallery(id) {
  if (!Number.isSafeInteger(Number(id)) || Number(id) < 1) {
    error.value = 'Enter a valid product ID.'
    return
  }

  loading.value = true
  error.value = ''

  try {
    gallery.value = unwrap(
      await productImageApi.gallery(id)
    )

    productId.value = id

  } catch (exception) {
    error.value = message(exception)
  } finally {
    loading.value = false
  }
}

function selectFile(event) {
  if (saving.value) return

  clearFiles()

  error.value = ''
  uploadSuccess.value = ''

  const files = Array.from(event.target.files || [])

  if (files.length > 10) {
    error.value = 'Select no more than 10 images at a time.'
    return
  }

  const allowedTypes = [
    'image/jpeg',
    'image/png',
    'image/webp',
  ]

  for (const file of files) {
    if (!allowedTypes.includes(file.type)) {
      error.value =
        'Only JPEG, PNG and WebP images are supported.'

      return
    }

    if (file.size > 5 * 1024 * 1024) {
      error.value =
        `${file.name} exceeds the 5 MB image limit.`

      return
    }

    if (file.size === 0) {
      error.value = `${file.name} is empty.`
      return
    }
  }

  selectedFiles.value = files.map(file => ({
    file,
    preview: URL.createObjectURL(file),
    alt_text: '',
  }))
}

async function upload() {
  if (
    saving.value ||
    !selectedFiles.value.length ||
    !gallery.value?.can_manage
  ) return

  saving.value = true
  error.value = ''
  uploadSuccess.value = ''

  const targetId = gallery.value.product_id

  let uploaded = 0
  let currentGallery = gallery.value

  const total = selectedFiles.value.length

  try {
    while (selectedFiles.value.length) {
      if (!currentGallery.can_manage) {
        throw new Error(
          'This gallery is no longer editable.'
        )
      }

      const item = selectedFiles.value[0]

      uploadProgress.value =
        `Uploading image ${uploaded + 1} of ${total}...`

      unwrap(
        await productImageApi.upload(targetId, {
          image: item.file,

          alt_text:
            item.alt_text.trim() ||
            uploadForm.alt_text.trim(),

          is_primary:
            uploaded === 0 &&
            uploadForm.is_primary,

          approval_version:
            currentGallery.approval_version,
        })
      )

      uploaded++

      URL.revokeObjectURL(item.preview)

      selectedFiles.value.shift()

      currentGallery = unwrap(
        await productImageApi.gallery(targetId)
      )

      gallery.value = currentGallery
    }

    clearFiles()

    uploadForm.alt_text = ''
    uploadForm.is_primary = false

    await load()

    uploadSuccess.value =
      `${uploaded} image(s) uploaded successfully.`

  } catch (exception) {
    error.value =
      `${uploaded} of ${total} images uploaded. ` +
      message(exception)

    try {
      gallery.value = unwrap(
        await productImageApi.gallery(targetId)
      )
    } catch {
      gallery.value = null
    }

  } finally {
    saving.value = false
    uploadProgress.value = ''
  }
}

async function updateImage(image, payload) {
  if (!gallery.value?.can_manage || saving.value) return

  saving.value = true
  error.value = ''

  try {
    unwrap(await productImageApi.update(
      gallery.value.product_id,
      image.id,
      {
        ...payload,
        approval_version: gallery.value.approval_version,
      }
    ))

    await openGallery(productId.value)
    await load()

  } catch (exception) {
    error.value = message(exception)
  } finally {
    saving.value = false
  }
}

async function removeImage(image) {
  if (!gallery.value?.can_manage || saving.value) return

  if (!window.confirm('Remove this image from the product gallery?')) {
    return
  }

  saving.value = true
  error.value = ''

  try {
    unwrap(await productImageApi.remove(
      gallery.value.product_id,
      image.id,
      gallery.value.approval_version
    ))

    await openGallery(productId.value)
    await load()

  } catch (exception) {
    error.value = message(exception)
  } finally {
    saving.value = false
  }
}

function search() {
  filters.page = 1
  load()
}

function changePage(page) {
  filters.page = page
  load()
}

onMounted(() => {
  load()
  loadStorefronts()
  loadProducts()
})
</script>

<template>
  <section class="cd-page">

    <header class="cd-header">
      <div>
        <div class="cd-eyebrow">
          IVISION CATALOGUE MANAGEMENT
        </div>

        <h1>Product Image Management</h1>

        <p>
          Manage product galleries, primary images and
          visual catalogue content across marketplace storefronts.
        </p>
      </div>

      <button
        class="cd-button"
        :disabled="loading || saving"
        @click="load"
      >
        <RefreshCw :size="15" />
        Refresh
      </button>
    </header>

    <div v-if="error" class="cd-error" role="alert">
      {{ error }}
    </div>

    <div class="cd-stats">
      <article
        v-for="[key, label] in statItems"
        :key="key"
        class="cd-card"
      >
        <div class="cd-stat-label">{{ label }}</div>
        <div class="cd-stat-value">
          {{ number(statistics[key]) }}
        </div>
      </article>
    </div>

    <article class="cd-card">

      <form
        class="cd-toolbar"
        @submit.prevent="openGallery(productId)"
      >
        <select
          v-model="selectedStore"
          aria-label="Filter by storefront"
          :disabled="saving"
          @change="loadProducts"
        >
          <option value="">All storefronts</option>

          <option
            v-for="store in storefrontOptions"
            :key="store.id"
            :value="store.id"
          >
            {{ store.name }}
          </option>
        </select>

        <input
          v-model="productSearch"
          placeholder="Search products by name or SKU"
          aria-label="Search products"
          :disabled="saving"
          @keydown.enter.prevent="loadProducts"
        />

        <button
          type="button"
          class="cd-button"
          :disabled="productLoading || saving"
          @click="loadProducts"
        >
          <Search :size="15" />
          Find Products
        </button>

        <select
          v-model="productId"
          aria-label="Select product"
          :disabled="productLoading || saving"
          required
        >
          <option value="">
            {{ productLoading
              ? 'Loading products...'
              : 'Select a product' }}
          </option>

          <option
            v-for="product in productOptions"
            :key="product.id"
            :value="product.id"
          >
            {{ product.name }}
            — {{ product.store?.name || 'Unassigned' }}
          </option>
        </select>

        <button
          class="cd-button cd-primary"
          :disabled="loading || saving"
        >
          <Images :size="15" />
          Open Product Gallery
        </button>
      </form>

      <div v-if="productError" class="cd-error">
        {{ productError }}
      </div>

      <p class="cd-muted">
        Showing up to 100 matching products.
        Refine your search to find a specific product.
      </p>

      <template v-if="gallery">

        <div class="cd-header">
          <div>
            <h2>{{ gallery.product_name }}</h2>
            <p>
              Product #{{ gallery.product_id }} ·
              {{ gallery.approval_status }}
            </p>
          </div>

          <button
            class="cd-button"
            :disabled="saving"
            @click="closeGallery"
          >
            <ArrowLeft :size="15" />
            Close Gallery
          </button>
        </div>

        <div
          v-if="!gallery.can_manage"
          class="cd-notice"
        >
          This gallery is read-only because of its approval
          status or your administrative permissions.
        </div>

        <form
          v-if="gallery.can_manage"
          class="cd-form"
          style="margin: 20px 0"
          @submit.prevent="upload"
        >
          <label class="cd-field">
            Product image

            <input
              ref="fileInput"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              multiple
              :disabled="saving"
              @change="selectFile"
            />
          </label>

          <p class="cd-muted">
            Upload up to 10 images at a time.
            JPEG, PNG or WebP. Maximum 5 MB per image.
          </p>

          <div
            v-if="selectedFiles.length"
            class="ivision-upload-previews"
          >
            <article
              v-for="(item, index) in selectedFiles"
              :key="item.preview"
              class="ivision-upload-preview"
            >
              <img
                :src="item.preview"
                :alt="item.alt_text || item.file.name"
              />

              <strong>{{ item.file.name }}</strong>

              <small>
                {{ (item.file.size / 1024).toFixed(0) }} KB
              </small>

              <input
                v-model="item.alt_text"
                maxlength="255"
                placeholder="Image description"
                :disabled="saving"
              />

              <button
                type="button"
                class="cd-button cd-danger"
                :disabled="saving"
                @click="removeSelectedFile(index)"
              >
                Remove
              </button>
            </article>
          </div>

          <label class="cd-field">
            Default alternative text

            <input
              v-model="uploadForm.alt_text"
              maxlength="255"
              placeholder="Describe the image"
            />
          </label>

          <label>
            <input
              v-model="uploadForm.is_primary"
              type="checkbox"
            />
            Set first uploaded image as primary
          </label>

          <button
            class="cd-button cd-primary"
            :disabled="saving || !selectedFiles.length"
          >
            <ImagePlus :size="15" />
            {{ saving
              ? uploadProgress || 'Saving...'
              : `Upload ${selectedFiles.length || ''} Image(s)` }}
          </button>
        </form>

        <div
          v-if="uploadSuccess"
          class="ivision-upload-success"
          role="status"
        >
          {{ uploadSuccess }}
        </div>

        <div
          v-if="!gallery.images?.length"
          class="cd-empty"
        >
          No gallery images have been uploaded.
        </div>

        <div v-else class="cd-gallery">

          <article
            v-for="image in gallery.images"
            :key="image.id"
            class="cd-image-card"
          >
            <a
              :href="image.url"
              target="_blank"
              rel="noopener noreferrer"
            >
              <img
                :src="image.url"
                :alt="image.alt_text || gallery.product_name"
                class="cd-image"
                loading="lazy"
              />
            </a>

            <div class="cd-image-content">

              <span
                v-if="image.is_primary"
                class="cd-badge cd-success"
              >
                Primary Image
              </span>

              <span v-else class="cd-badge cd-neutral">
                Gallery Image
              </span>

              <template v-if="gallery.can_manage">

                <label class="cd-field">
                  Alternative text

                  <input
                    v-model="image.alt_text"
                    maxlength="255"
                  />
                </label>

                <label class="cd-field">
                  Display order

                  <input
                    v-model.number="image.sort_order"
                    type="number"
                    min="0"
                    max="1000"
                  />
                </label>

                <button
                  class="cd-button"
                  :disabled="saving"
                  @click="updateImage(image, {
                    alt_text: image.alt_text,
                    sort_order: image.sort_order,
                  })"
                >
                  Save Changes
                </button>

                <button
                  v-if="!image.is_primary"
                  class="cd-button"
                  :disabled="saving"
                  @click="updateImage(image, {
                    is_primary: true,
                  })"
                >
                  <Star :size="14" />
                  Set Primary
                </button>

                <button
                  class="cd-button cd-danger"
                  :disabled="saving"
                  @click="removeImage(image)"
                >
                  <Trash2 :size="14" />
                  Remove Image
                </button>

              </template>

              <span v-else class="cd-muted">
                {{ image.alt_text || 'No alternative text' }}
              </span>

            </div>
          </article>
        </div>
      </template>
    </article>

    <article class="cd-card">

      <h2>Image Directory</h2>

      <form class="cd-toolbar" @submit.prevent="search">
        <input
          v-model="filters.search"
          class="cd-search"
          placeholder="Search product names or image descriptions"
          aria-label="Search images"
        />

        <button class="cd-button" :disabled="loading">
          <Search :size="15" />
          Search
        </button>
      </form>

      <div v-if="loading" class="cd-empty">
        Loading product images...
      </div>

      <div v-else-if="!records.length" class="cd-empty">
        No matching product images found.
      </div>

      <div v-else class="cd-gallery">

        <article
          v-for="image in records"
          :key="image.id"
          class="cd-image-card"
        >
          <img
            :src="image.url"
            :alt="image.alt_text || image.product?.name"
            class="cd-image"
            loading="lazy"
          />

          <div class="cd-image-content">
            <strong>{{ image.product?.name || 'Product' }}</strong>

            <span class="cd-muted">
              {{ image.product?.store?.name || 'Unassigned storefront' }}
            </span>

            <span
              v-if="image.is_primary"
              class="cd-badge cd-success"
            >
              Primary Image
            </span>

            <button
              class="cd-button"
              @click="openGallery(image.product_id)"
            >
              Manage Gallery
            </button>
          </div>
        </article>

      </div>

      <div class="cd-pagination">

        <span class="cd-muted">
          {{ pagination.total }} images
        </span>

        <div class="cd-actions">
          <button
            class="cd-button"
            :disabled="loading || pagination.current_page <= 1"
            @click="changePage(pagination.current_page - 1)"
          >
            Previous
          </button>

          <span class="cd-muted">
            {{ pagination.current_page }} /
            {{ pagination.last_page }}
          </span>

          <button
            class="cd-button"
            :disabled="loading ||
              pagination.current_page >= pagination.last_page"
            @click="changePage(pagination.current_page + 1)"
          >
            Next
          </button>
        </div>
      </div>

    </article>
  </section>
</template>


<style scoped>
.ivision-upload-previews {
  display: grid;
  grid-template-columns:
    repeat(auto-fill, minmax(180px, 1fr));
  gap: 16px;
  margin: 16px 0;
}

.ivision-upload-preview {
  display: grid;
  gap: 10px;
  padding: 12px;
  min-width: 0;
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
}

.ivision-upload-preview img {
  width: 100%;
  height: 150px;
  object-fit: contain;
  background: #f8fafc;
  border-radius: 6px;
}

.ivision-upload-preview strong {
  font-size: 12px;
  overflow-wrap: anywhere;
}

.ivision-upload-preview small {
  color: #64748b;
}

.ivision-upload-preview input {
  width: 100%;
  box-sizing: border-box;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 9px;
  font: inherit;
  font-size: 12px;
}

.ivision-upload-success {
  padding: 14px;
  margin: 16px 0;
  background: #ecfdf5;
  border: 1px solid #a7f3d0;
  border-radius: 8px;
  color: #047857;
  font-size: 13px;
}

.cd-toolbar select {
  min-height: 38px;
  padding: 8px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 7px;
  background: #fff;
  font: inherit;
  font-size: 13px;
}
</style>
