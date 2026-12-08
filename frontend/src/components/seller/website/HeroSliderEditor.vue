<script setup>
import { computed, ref, onMounted } from 'vue'
import { api } from '@/api/http'

import {
  Plus,
  Trash2,
  ArrowUp,
  ArrowDown,
  ImagePlus,
  Upload,
  RefreshCw
} from 'lucide-vue-next'

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => []
  },
  disabled: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits(['update:modelValue'])

const media = ref([])
const loadingMedia = ref(false)
const uploading = ref(false)
const mediaError = ref('')

const slides = computed(() =>
  Array.isArray(props.modelValue)
    ? props.modelValue
    : []
)

function addSlide() {
  if (slides.value.length >= 6) return

  emit('update:modelValue', [
    ...slides.value,
    {
      eyebrow: '',
      heading: '',
      description: '',
      image: '',
      imageAlt: '',
      primaryLabel: 'Shop Now',
      secondaryLabel: 'Explore Collections',
      enabled: true
    }
  ])
}

function updateSlide(index, field, value) {
  emit(
    'update:modelValue',
    slides.value.map((slide, position) =>
      position === index
        ? { ...slide, [field]: value }
        : slide
    )
  )
}

function removeSlide(index) {
  emit(
    'update:modelValue',
    slides.value.filter(
      (_, position) => position !== index
    )
  )
}

function moveSlide(index, direction) {
  const destination = index + direction

  if (
    destination < 0 ||
    destination >= slides.value.length
  ) return

  const updated = [...slides.value]

  ;[updated[index], updated[destination]] = [
    updated[destination],
    updated[index]
  ]

  emit('update:modelValue', updated)
}

async function loadMedia() {
  loadingMedia.value = true
  mediaError.value = ''

  try {
    const response = await api(
      '/seller/website/media',
      {
        params: {
          collection: 'hero',
          per_page: 100
        }
      }
    )

    media.value = Array.isArray(response.data)
      ? response.data
      : []

  } catch (error) {
    mediaError.value =
      error.message || 'Unable to load your media library.'
  } finally {
    loadingMedia.value = false
  }
}

function selectImage(index, url) {
  const selected = media.value.find(
    item => item.url === url
  )

  emit(
    'update:modelValue',
    slides.value.map((slide, position) =>
      position === index
        ? {
            ...slide,
            image: selected?.url || '',
            imageAlt: selected?.alt_text || ''
          }
        : slide
    )
  )
}

async function uploadImage(event, index) {
  const file = event.target.files?.[0]

  if (!file || uploading.value) return

  mediaError.value = ''

  if (
    !['image/jpeg', 'image/png', 'image/webp']
      .includes(file.type)
  ) {
    mediaError.value = 'Choose a JPG, PNG or WebP image.'
    event.target.value = ''
    return
  }

  if (file.size > 5 * 1024 * 1024) {
    mediaError.value = 'The image must not exceed 5 MB.'
    event.target.value = ''
    return
  }

  uploading.value = true

  try {
    const body = new FormData()

    body.append('image', file)
    body.append('collection', 'hero')

    const response = await api(
      '/seller/website/media',
      {
        method: 'POST',
        body
      }
    )

    const uploaded = response.media

    if (!uploaded?.url) {
      throw new Error('Image URL was not returned.')
    }

    media.value = [
      uploaded,
      ...media.value.filter(
        item => item.id !== uploaded.id
      )
    ]

    selectImage(index, uploaded.url)

  } catch (error) {
    mediaError.value =
      error.message || 'Unable to upload the image.'
  } finally {
    uploading.value = false
    event.target.value = ''
  }
}

onMounted(loadMedia)
</script>

<template>
  <section class="hero-editor">

    <div class="editor-heading">
      <div>
        <span class="eyebrow">
          HOMEPAGE CUSTOMISATION
        </span>

        <h2>Hero Banner & Slides</h2>

        <p>
          Create and manage the promotional banners
          displayed on your website.
        </p>
      </div>

      <span class="slide-counter">
        {{ slides.length }} / 6 slides
      </span>
    </div>

    <fieldset :disabled="disabled || uploading">

      <div class="toolbar">

        <button
          type="button"
          class="primary-button"
          :disabled="slides.length >= 6"
          @click="addSlide"
        >
          <Plus :size="17" />
          Add Slide
        </button>

        <button
          type="button"
          class="secondary-button"
          :disabled="loadingMedia"
          @click="loadMedia"
        >
          <RefreshCw :size="16" />
          Refresh Media
        </button>

      </div>

      <p
        v-if="mediaError"
        class="error-message"
        role="alert"
      >
        {{ mediaError }}
      </p>

      <div
        v-if="!slides.length"
        class="empty-state"
      >
        <ImagePlus :size="38" />

        <h3>No custom slides</h3>

        <p>
          Your existing homepage banner will be used
          until you add a custom slide.
        </p>

        <button
          type="button"
          class="secondary-button"
          @click="addSlide"
        >
          Create First Slide
        </button>
      </div>

      <article
        v-for="(slide, index) in slides"
        :key="index"
        class="slide-card"
      >

        <div class="slide-header">

          <strong>Slide {{ index + 1 }}</strong>

          <div class="slide-actions">

            <button
              type="button"
              aria-label="Move slide up"
              :disabled="index === 0"
              @click="moveSlide(index, -1)"
            >
              <ArrowUp :size="17" />
            </button>

            <button
              type="button"
              aria-label="Move slide down"
              :disabled="index === slides.length - 1"
              @click="moveSlide(index, 1)"
            >
              <ArrowDown :size="17" />
            </button>

            <button
              type="button"
              class="delete-button"
              aria-label="Remove slide"
              @click="removeSlide(index)"
            >
              <Trash2 :size="17" />
            </button>

          </div>
        </div>

        <div class="slide-body">

          <div class="image-column">

            <div class="image-preview">

              <img
                v-if="slide.image"
                :src="slide.image"
                :alt="slide.imageAlt || 'Banner preview'"
              />

              <div v-else class="image-placeholder">
                <ImagePlus :size="34" />
                <span>No banner image selected</span>
              </div>

            </div>

            <label class="field">
              <span>Choose from media library</span>

              <select
                :value="slide.image || ''"
                @change="selectImage(index, $event.target.value)"
              >
                <option value="">No image</option>

                <option
                  v-if="slide.image && !media.some(item => item.url === slide.image)"
                  :value="slide.image"
                >
                  Current image
                </option>

                <option
                  v-for="item in media"
                  :key="item.id"
                  :value="item.url"
                >
                  {{ item.name || item.original_name }}
                </option>
              </select>
            </label>

            <label class="upload-label">
              <Upload :size="17" />

              {{ uploading ? 'Uploading...' : 'Upload Banner Image' }}

              <input
                type="file"
                accept="image/jpeg,image/png,image/webp"
                @change="uploadImage($event, index)"
              />
            </label>

            <small>
              JPG, PNG or WebP. Maximum 5 MB.
              Recommended landscape image: 1920 × 700 pixels.
            </small>

            <label class="field">
              <span>Image alternative text</span>

              <input
                :value="slide.imageAlt"
                maxlength="200"
                @input="updateSlide(index, 'imageAlt', $event.target.value)"
              />
            </label>

          </div>

          <div class="content-column">

            <label class="field">
              <span>Small heading</span>

              <input
                :value="slide.eyebrow"
                maxlength="80"
                placeholder="NEW COLLECTION"
                @input="updateSlide(index, 'eyebrow', $event.target.value)"
              />
            </label>

            <label class="field">
              <span>Main heading *</span>

              <input
                :value="slide.heading"
                maxlength="150"
                required
                placeholder="Enter your banner heading"
                @input="updateSlide(index, 'heading', $event.target.value)"
              />
            </label>

            <label class="field">
              <span>Description</span>

              <textarea
                :value="slide.description"
                maxlength="500"
                rows="4"
                placeholder="Describe your collection or promotion"
                @input="updateSlide(index, 'description', $event.target.value)"
              />
            </label>

            <div class="button-fields">

              <label class="field">
                <span>Primary button</span>

                <input
                  :value="slide.primaryLabel"
                  maxlength="40"
                  @input="updateSlide(index, 'primaryLabel', $event.target.value)"
                />
              </label>

              <label class="field">
                <span>Secondary button</span>

                <input
                  :value="slide.secondaryLabel"
                  maxlength="40"
                  @input="updateSlide(index, 'secondaryLabel', $event.target.value)"
                />
              </label>

            </div>

            <label class="checkbox-field">

              <input
                type="checkbox"
                :checked="slide.enabled !== false"
                @change="updateSlide(index, 'enabled', $event.target.checked)"
              />

              Display this slide on my website

            </label>

          </div>

        </div>

      </article>

    </fieldset>

    <div class="editor-note">
      Changes become visible on your website
      after publication.
    </div>

  </section>
</template>

<style scoped>
.hero-editor {
  padding: 26px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #fff;
  color: #0f172a;
}

.editor-heading {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 20px;
  margin-bottom: 24px;
}

.eyebrow {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.8px;
  color: #64748b;
}

.editor-heading h2 {
  margin: 8px 0;
  font-size: 24px;
  font-weight: 650;
}

.editor-heading p {
  margin: 0;
  color: #64748b;
  font-size: 14px;
  line-height: 1.6;
}

.slide-counter {
  white-space: nowrap;
  padding: 8px 12px;
  background: #f1f5f9;
  border-radius: 6px;
  font-size: 12px;
  font-weight: 600;
}

fieldset {
  padding: 0;
  margin: 0;
  border: 0;
  min-width: 0;
}

.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 22px;
}

button,
.upload-label {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 15px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #fff;
  color: #334155;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

.primary-button {
  background: #0f172a;
  color: #fff;
  border-color: #0f172a;
}

button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 48px 20px;
  border: 1px dashed #cbd5e1;
  border-radius: 8px;
  text-align: center;
  color: #64748b;
}

.empty-state h3 {
  color: #0f172a;
  margin-bottom: 0;
}

.empty-state p {
  max-width: 380px;
  font-size: 14px;
  line-height: 1.6;
}

.slide-card {
  margin-bottom: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  overflow: hidden;
}

.slide-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 14px 20px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.slide-actions {
  display: flex;
  gap: 7px;
}

.slide-actions button {
  padding: 7px;
}

.delete-button {
  color: #b91c1c;
}

.slide-body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  gap: 24px;
  padding: 22px;
}

.image-column,
.content-column {
  display: flex;
  flex-direction: column;
  gap: 15px;
  min-width: 0;
}

.image-preview {
  aspect-ratio: 16 / 9;
  background: #f1f5f9;
  border-radius: 7px;
  overflow: hidden;
}

.image-preview img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.image-placeholder {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  color: #64748b;
  font-size: 13px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  font-size: 13px;
  font-weight: 600;
}

.field input,
.field textarea,
.field select {
  width: 100%;
  min-width: 0;
  padding: 11px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #fff;
  color: #0f172a;
  font: inherit;
  font-weight: 400;
  box-sizing: border-box;
}

.field textarea {
  resize: vertical;
}

.upload-label input {
  width: 100%;
  font-size: 12px;
}

.upload-label {
  flex-wrap: wrap;
}

small {
  font-size: 12px;
  line-height: 1.6;
  color: #64748b;
}

.button-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.checkbox-field {
  display: flex;
  align-items: center;
  gap: 9px;
  font-size: 13px;
}

.editor-note {
  margin-top: 20px;
  padding: 14px;
  border-radius: 6px;
  background: #f8fafc;
  color: #475569;
  font-size: 13px;
}

.error-message {
  color: #b91c1c;
  font-size: 13px;
}

@media (max-width: 900px) {
  .slide-body {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 600px) {
  .hero-editor {
    padding: 16px;
  }

  .editor-heading {
    flex-wrap: wrap;
  }

  .button-fields {
    grid-template-columns: 1fr;
  }

  .slide-body {
    padding: 14px;
  }
}
</style>
