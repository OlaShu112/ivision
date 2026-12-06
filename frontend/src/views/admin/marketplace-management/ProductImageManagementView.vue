<script setup>
import { ref, reactive, onMounted } from 'vue'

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
const selectedFile = ref(null)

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
  selectedFile.value = event.target.files?.[0] || null
}

async function upload() {
  if (!selectedFile.value || !gallery.value?.can_manage) {
    return
  }

  if (selectedFile.value.size > 5 * 1024 * 1024) {
    error.value = 'Images must not exceed 5 MB.'
    return
  }

  saving.value = true
  error.value = ''

  try {
    unwrap(await productImageApi.upload(
      gallery.value.product_id,
      {
        image: selectedFile.value,
        alt_text: uploadForm.alt_text,
        is_primary: uploadForm.is_primary,
        approval_version: gallery.value.approval_version,
      }
    ))

    selectedFile.value = null
    uploadForm.alt_text = ''
    uploadForm.is_primary = false

    await openGallery(productId.value)
    await load()

  } catch (exception) {
    error.value = message(exception)
  } finally {
    saving.value = false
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

onMounted(load)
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
        <input
          v-model="productId"
          type="number"
          min="1"
          placeholder="Enter product ID"
          aria-label="Product ID"
          required
        />

        <button
          class="cd-button cd-primary"
          :disabled="loading || saving"
        >
          <Images :size="15" />
          Open Product Gallery
        </button>
      </form>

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
            @click="gallery = null"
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
              type="file"
              accept="image/jpeg,image/png,image/webp"
              required
              @change="selectFile"
            />
          </label>

          <label class="cd-field">
            Alternative text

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
            Set as primary image
          </label>

          <button
            class="cd-button cd-primary"
            :disabled="saving || !selectedFile"
          >
            <ImagePlus :size="15" />
            {{ saving ? 'Saving...' : 'Upload Image' }}
          </button>
        </form>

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
