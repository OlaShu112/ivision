<script setup>
import { computed } from 'vue'

import {
  Truck,
  Package,
  ShieldCheck,
  Headset,
  Gift,
  RefreshCw,
  Award,
  Plus,
  Trash2,
  ArrowUp,
  ArrowDown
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

const iconOptions = [
  { value: 'truck', label: 'Delivery', component: Truck },
  { value: 'package', label: 'Packaging', component: Package },
  { value: 'shield', label: 'Security', component: ShieldCheck },
  { value: 'support', label: 'Customer Support', component: Headset },
  { value: 'gift', label: 'Gifts and Rewards', component: Gift },
  { value: 'returns', label: 'Returns', component: RefreshCw },
  { value: 'award', label: 'Quality', component: Award }
]

const benefits = computed(() =>
  Array.isArray(props.modelValue)
    ? props.modelValue
    : []
)

const visibleBenefits = computed(() =>
  benefits.value.filter(
    item => item.enabled !== false && item.title
  )
)

function resolveIcon(value) {
  return iconOptions.find(
    item => item.value === value
  )?.component || Award
}

function addBenefit() {
  if (benefits.value.length >= 4) return

  emit('update:modelValue', [
    ...benefits.value,
    {
      icon: 'truck',
      title: '',
      description: '',
      enabled: true
    }
  ])
}

function updateBenefit(index, field, value) {
  emit(
    'update:modelValue',
    benefits.value.map((item, position) =>
      position === index
        ? { ...item, [field]: value }
        : item
    )
  )
}

function removeBenefit(index) {
  emit(
    'update:modelValue',
    benefits.value.filter(
      (_, position) => position !== index
    )
  )
}

function moveBenefit(index, direction) {
  const destination = index + direction

  if (
    destination < 0 ||
    destination >= benefits.value.length
  ) return

  const updated = [...benefits.value]

  ;[updated[index], updated[destination]] = [
    updated[destination],
    updated[index]
  ]

  emit('update:modelValue', updated)
}
</script>

<template>
  <section class="benefits-editor">

    <div class="editor-heading">

      <div>
        <span class="eyebrow">
          HOMEPAGE CUSTOMISATION
        </span>

        <h2>Customer Benefits</h2>

        <p>
          Highlight the advantages of shopping
          with your business.
        </p>
      </div>

      <span class="counter">
        {{ benefits.length }} / 4 benefits
      </span>

    </div>

    <fieldset :disabled="disabled">

      <div class="toolbar">

        <button
          type="button"
          class="primary-button"
          :disabled="benefits.length >= 4"
          @click="addBenefit"
        >
          <Plus :size="17" />
          Add Benefit
        </button>

      </div>

      <div
        v-if="!benefits.length"
        class="empty-state"
      >
        <Award :size="36" />

        <h3>No customer benefits configured</h3>

        <p>
          Add information about delivery, returns,
          product quality or customer support.
        </p>

        <button
          type="button"
          @click="addBenefit"
        >
          Add First Benefit
        </button>
      </div>

      <article
        v-for="(benefit, index) in benefits"
        :key="index"
        class="benefit-card"
      >

        <div class="benefit-header">

          <div class="benefit-title">

            <component
              :is="resolveIcon(benefit.icon)"
              :size="22"
            />

            <strong>Benefit {{ index + 1 }}</strong>

          </div>

          <div class="actions">

            <button
              type="button"
              aria-label="Move benefit up"
              :disabled="index === 0"
              @click="moveBenefit(index, -1)"
            >
              <ArrowUp :size="16" />
            </button>

            <button
              type="button"
              aria-label="Move benefit down"
              :disabled="index === benefits.length - 1"
              @click="moveBenefit(index, 1)"
            >
              <ArrowDown :size="16" />
            </button>

            <button
              type="button"
              class="delete-button"
              aria-label="Remove benefit"
              @click="removeBenefit(index)"
            >
              <Trash2 :size="16" />
            </button>

          </div>

        </div>

        <div class="benefit-body">

          <label class="field">

            <span>Benefit icon</span>

            <select
              :value="benefit.icon"
              @change="updateBenefit(
                index,
                'icon',
                $event.target.value
              )"
            >

              <option
                v-for="option in iconOptions"
                :key="option.value"
                :value="option.value"
              >
                {{ option.label }}
              </option>

            </select>

          </label>

          <label class="field">

            <span>Benefit title *</span>

            <input
              :value="benefit.title"
              maxlength="80"
              required
              placeholder="e.g. Customer Support"
              @input="updateBenefit(
                index,
                'title',
                $event.target.value
              )"
            />

          </label>

          <label class="field full-width">

            <span>Short description</span>

            <textarea
              :value="benefit.description"
              maxlength="150"
              rows="2"
              placeholder="Describe this customer benefit"
              @input="updateBenefit(
                index,
                'description',
                $event.target.value
              )"
            />

            <small>
              {{ (benefit.description || '').length }}
              / 150 characters
            </small>

          </label>

          <label class="checkbox-field full-width">

            <input
              type="checkbox"
              :checked="benefit.enabled !== false"
              @change="updateBenefit(
                index,
                'enabled',
                $event.target.checked
              )"
            />

            Display this benefit on my website

          </label>

        </div>

      </article>

    </fieldset>

    <div
      v-if="visibleBenefits.length"
      class="preview-section"
    >

      <div class="preview-heading">

        <h3>Website Preview</h3>

        <span>Unpublished preview</span>

      </div>

      <div
        class="preview-grid"
        :style="{
          '--preview-columns': visibleBenefits.length
        }"
      >

        <div
          v-for="(benefit, index) in visibleBenefits"
          :key="index"
          class="preview-item"
        >

          <component
            :is="resolveIcon(benefit.icon)"
            :size="30"
            :stroke-width="1.5"
          />

          <div>

            <strong>{{ benefit.title }}</strong>

            <p>{{ benefit.description }}</p>

          </div>

        </div>

      </div>

    </div>

    <div class="editor-note">
      Only advertise benefits that your business
      genuinely provides. Changes become visible
      on your website after publication.
    </div>

  </section>
</template>

<style scoped>
.benefits-editor {
  padding: 26px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  color: #0f172a;
}

.editor-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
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
  font-size: 14px;
  line-height: 1.6;
  color: #64748b;
}

.counter {
  padding: 8px 12px;
  border-radius: 6px;
  background: #f1f5f9;
  font-size: 12px;
  font-weight: 600;
  white-space: nowrap;
}

fieldset {
  border: 0;
  padding: 0;
  margin: 0;
  min-width: 0;
}

.toolbar {
  display: flex;
  margin-bottom: 22px;
}

button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 15px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
  color: #334155;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
}

button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.primary-button {
  background: #0f172a;
  border-color: #0f172a;
  color: #ffffff;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 42px 20px;
  border: 1px dashed #cbd5e1;
  border-radius: 8px;
  color: #64748b;
  text-align: center;
}

.empty-state h3 {
  margin-bottom: 0;
  color: #0f172a;
}

.empty-state p {
  max-width: 420px;
  font-size: 14px;
  line-height: 1.6;
}

.benefit-card {
  margin-bottom: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  overflow: hidden;
}

.benefit-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 14px 20px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.benefit-title,
.actions {
  display: flex;
  align-items: center;
  gap: 9px;
}

.actions button {
  padding: 7px;
}

.delete-button {
  color: #b91c1c;
}

.benefit-body {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
  padding: 22px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 7px;
  min-width: 0;
  font-size: 13px;
  font-weight: 600;
}

.field input,
.field select,
.field textarea {
  width: 100%;
  padding: 11px 12px;
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  background: #ffffff;
  color: #0f172a;
  font: inherit;
  font-weight: 400;
  box-sizing: border-box;
}

.field textarea {
  resize: vertical;
}

.full-width {
  grid-column: 1 / -1;
}

small {
  color: #64748b;
  font-size: 11px;
  font-weight: 400;
}

.checkbox-field {
  display: flex;
  align-items: center;
  gap: 9px;
  font-size: 13px;
}

.preview-section {
  margin-top: 28px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
}

.preview-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 18px;
}

.preview-heading h3 {
  margin: 0;
  font-size: 16px;
}

.preview-heading span {
  font-size: 11px;
  color: #64748b;
}

.preview-grid {
  display: grid;
  grid-template-columns:
    repeat(var(--preview-columns, 4), minmax(0, 1fr));
  gap: 16px;
  padding: 20px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
}

.preview-item {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.preview-item svg {
  flex-shrink: 0;
}

.preview-item strong {
  font-size: 13px;
  overflow-wrap: anywhere;
}

.preview-item p {
  margin: 5px 0 0;
  font-size: 12px;
  line-height: 1.5;
  color: #64748b;
  overflow-wrap: anywhere;
}

.editor-note {
  margin-top: 20px;
  padding: 14px;
  border-radius: 6px;
  background: #f8fafc;
  color: #475569;
  font-size: 13px;
  line-height: 1.6;
}

@media (max-width: 1000px) {
  .preview-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 600px) {
  .benefits-editor {
    padding: 16px;
  }

  .editor-heading {
    flex-wrap: wrap;
  }

  .benefit-body {
    grid-template-columns: 1fr;
    padding: 14px;
  }

  .preview-grid {
    grid-template-columns: 1fr;
  }

  .benefit-header {
    padding: 12px;
  }
}
</style>
