<script setup>
import { ref, computed } from 'vue'

import {
  Search,
  ShieldCheck,
  AlertTriangle,
  LockKeyhole,
} from 'lucide-vue-next'

const props = defineProps({

  groups: {
    type: Array,
    default: () => [],
  },

  modelValue: {
    type: Array,
    default: () => [],
  },

  disabled: {
    type: Boolean,
    default: false,
  },

  loading: {
    type: Boolean,
    default: false,
  },

})

const emit = defineEmits([
  'update:modelValue',
])

const search = ref('')

const selected = computed(
  () => new Set(props.modelValue)
)

const allPermissions = computed(() =>
  props.groups.flatMap(
    group => group.permissions || []
  )
)

const assignablePermissions = computed(() =>
  allPermissions.value.filter(
    permission => permission.assignable === true
  )
)

const filteredGroups = computed(() => {

  const query = search.value
    .trim()
    .toLowerCase()

  if (!query) {
    return props.groups
  }

  return props.groups
    .map(group => {

      const matchesGroup = String(
        group.label || ''
      ).toLowerCase().includes(query)

      return {

        ...group,

        permissions: matchesGroup
          ? group.permissions || []
          : (group.permissions || []).filter(
              permission =>
                String(permission.label || '')
                  .toLowerCase()
                  .includes(query)
                ||
                String(permission.key || '')
                  .toLowerCase()
                  .includes(query)
            ),

      }

    })
    .filter(
      group => group.permissions.length > 0
    )

})

const selectedCount = computed(() =>
  assignablePermissions.value.filter(
    permission => selected.value.has(permission.key)
  ).length
)

const selectedModules = computed(() =>
  props.groups.filter(group =>
    (group.permissions || []).some(
      permission => selected.value.has(permission.key)
    )
  ).length
)

const sensitivePermissions = computed(() =>
  allPermissions.value.filter(
    permission =>
      permission.sensitive === true
      && selected.value.has(permission.key)
  )
)

function isSelected(permission) {

  return selected.value.has(permission.key)

}

function canChange(permission) {

  return !props.disabled
    && permission.assignable === true

}

function togglePermission(permission, checked) {

  if (!canChange(permission)) {
    return
  }

  const next = new Set(props.modelValue)

  if (checked) {

    next.add(permission.key)

  } else {

    next.delete(permission.key)

  }

  emit(
    'update:modelValue',
    Array.from(next)
  )

}

function groupAssignable(group) {

  return (group.permissions || []).filter(
    permission => permission.assignable === true
  )

}

function groupSelectedCount(group) {

  return groupAssignable(group).filter(
    permission => selected.value.has(permission.key)
  ).length

}

function groupAllSelected(group) {

  const permissions = groupAssignable(group)

  return permissions.length > 0
    && permissions.every(
      permission => selected.value.has(permission.key)
    )

}

function toggleGroup(group, checked) {

  if (props.disabled) {
    return
  }

  const next = new Set(props.modelValue)

  for (const permission of groupAssignable(group)) {

    if (checked) {

      next.add(permission.key)

    } else {

      next.delete(permission.key)

    }

  }

  emit(
    'update:modelValue',
    Array.from(next)
  )

}

function clearAll() {

  if (props.disabled) {
    return
  }

  const assignableKeys = new Set(
    assignablePermissions.value.map(
      permission => permission.key
    )
  )

  emit(
    'update:modelValue',
    props.modelValue.filter(
      key => !assignableKeys.has(key)
    )
  )

}
</script>

<template>
  <section class="permission-selector">

    <div class="selector-heading">

      <div>
        <h2>Assign Permissions</h2>

        <p>
          Select the permissions that users assigned
          to this role will receive.
        </p>
      </div>

      <ShieldCheck :size="26" />

    </div>

    <div class="permission-toolbar">

      <div class="permission-search">

        <Search :size="18" />

        <input
          v-model="search"
          type="search"
          placeholder="Search permissions..."
          aria-label="Search permissions"
        />

      </div>

      <button
        type="button"
        class="clear-button"
        :disabled="disabled"
        @click="clearAll"
      >
        Clear all
      </button>

    </div>

    <div class="selection-count">

      {{ selectedCount }} of
      {{ assignablePermissions.length }}
      permissions selected

    </div>

    <div
      v-if="loading"
      class="permission-empty"
    >
      Loading registered permissions...
    </div>

    <div
      v-else-if="!filteredGroups.length"
      class="permission-empty"
    >
      No matching permissions found.
    </div>

    <div
      v-else
      class="permission-groups"
    >

      <article
        v-for="group in filteredGroups"
        :key="group.key"
        class="permission-group"
      >

        <header class="group-header">

          <div>

            <h3>{{ group.label }}</h3>

            <small>
              {{ groupSelectedCount(group) }}
              of
              {{ groupAssignable(group).length }}
              selected
            </small>

          </div>

          <label class="select-all">

            <input
              type="checkbox"
              :checked="groupAllSelected(group)"
              :indeterminate="
                groupSelectedCount(group) > 0
                && !groupAllSelected(group)
              "
              :disabled="
                disabled
                || !groupAssignable(group).length
              "
              @change="
                toggleGroup(
                  group,
                  $event.target.checked
                )
              "
            />

            Select all

          </label>

        </header>

        <div class="permission-grid">

          <label
            v-for="permission in group.permissions"
            :key="permission.key"
            class="permission-item"
            :class="{
              selected: isSelected(permission),
              unavailable: !permission.assignable,
            }"
          >

            <button
              type="button"
              class="permission-checkbox"
              role="checkbox"
              :aria-checked="isSelected(permission)"
              :aria-label="permission.label"
              :disabled="!canChange(permission)"
              :class="{ checked: isSelected(permission) }"
              @click.stop.prevent="
                togglePermission(
                  permission,
                  !isSelected(permission)
                )
              "
            >
              {{ isSelected(permission) ? '✓' : '' }}
            </button>

            <div class="permission-information">

              <span>
                {{ permission.label }}
              </span>

              <small
                v-if="permission.description"
              >
                {{ permission.description }}
              </small>

            </div>

            <LockKeyhole
              v-if="!permission.assignable"
              :size="15"
              class="restricted-icon"
            />

            <AlertTriangle
              v-else-if="permission.sensitive"
              :size="15"
              class="sensitive-icon"
            />

          </label>

        </div>

      </article>

    </div>

    <div
      v-if="sensitivePermissions.length"
      class="security-warning"
    >

      <AlertTriangle :size="21" />

      <div>

        <strong>
          Sensitive permissions selected
        </strong>

        <p>
          This role contains
          {{ sensitivePermissions.length }}
          sensitive administrative permissions.
          Additional backend authorisation
          will be required.
        </p>

      </div>

    </div>

    <div class="permission-summary">

      <h3>Permission Summary</h3>

      <div class="summary-grid">

        <div class="summary-item">

          <span>Modules selected</span>

          <strong>
            {{ selectedModules }}
          </strong>

        </div>

        <div class="summary-item">

          <span>Granted permissions</span>

          <strong>
            {{ selectedCount }}
          </strong>

        </div>

        <div class="summary-item">

          <span>Not granted</span>

          <strong>
            {{
              assignablePermissions.length
              - selectedCount
            }}
          </strong>

        </div>

      </div>

    </div>

  </section>
</template>

<style scoped>

.permission-selector {
  display: flex;
  flex-direction: column;
  gap: 22px;
  color: #1e293b;
}

.selector-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
}

.selector-heading h2 {
  margin: 0 0 8px;
  font-size: 20px;
  font-weight: 700;
}

.selector-heading p {
  margin: 0;
  font-size: 13px;
  color: #64748b;
  line-height: 1.6;
}

.selector-heading svg {
  color: #64748b;
  flex-shrink: 0;
}

.permission-toolbar {
  display: flex;
  align-items: center;
  gap: 12px;
}

.permission-search {
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
  padding: 0 14px;
  min-height: 44px;
  border: 1px solid #dbe2ea;
  border-radius: 8px;
  background: #ffffff;
  color: #64748b;
}

.permission-search input {
  width: 100%;
  border: none;
  outline: none;
  background: transparent;
  color: #1e293b;
  font: inherit;
  font-size: 13px;
}

.permission-search:focus-within {
  border-color: #64748b;
  box-shadow: 0 0 0 3px #e2e8f0;
}

.clear-button {
  padding: 11px 17px;
  background: #ffffff;
  border: 1px solid #dbe2ea;
  border-radius: 8px;
  font-size: 13px;
  cursor: pointer;
  color: #334155;
}

.clear-button:hover:not(:disabled) {
  background: #f8fafc;
}

.clear-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.selection-count {
  color: #64748b;
  font-size: 13px;
  font-weight: 600;
}

.permission-groups {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.permission-group {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  overflow: hidden;
}

.group-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 15px;
  padding: 18px 20px;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.group-header h3 {
  margin: 0 0 5px;
  font-size: 14px;
  font-weight: 700;
}

.group-header small {
  font-size: 11px;
  color: #64748b;
}

.select-all {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  white-space: nowrap;
  cursor: pointer;
}

.permission-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
  padding: 18px;
}

.permission-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px;
  border: 1px solid transparent;
  border-radius: 7px;
  cursor: pointer;
}

.permission-item:hover {
  background: #f8fafc;
}

.permission-item.selected {
  background: #f1f5f9;
  border-color: #cbd5e1;
}

.permission-item.unavailable {
  opacity: 0.55;
  cursor: not-allowed;
}

.permission-item input,
.select-all input {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
  appearance: auto !important;
  -webkit-appearance: checkbox !important;
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  accent-color: #172033;
  cursor: pointer;
}

.permission-item input:disabled,
.select-all input:disabled {
  cursor: not-allowed;
}

.permission-information {
  flex: 1;
  min-width: 0;
}

.permission-information span {
  display: block;
  font-size: 13px;
  line-height: 1.5;
}

.permission-information small {
  display: block;
  margin-top: 5px;
  color: #64748b;
  font-size: 11px;
  line-height: 1.5;
}

.sensitive-icon {
  color: #b45309;
  flex-shrink: 0;
}

.restricted-icon {
  color: #64748b;
  flex-shrink: 0;
}

.permission-empty {
  padding: 35px;
  text-align: center;
  background: #f8fafc;
  border: 1px dashed #cbd5e1;
  border-radius: 10px;
  color: #64748b;
  font-size: 13px;
}

.security-warning {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 18px;
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 8px;
  color: #92400e;
}

.security-warning svg {
  flex-shrink: 0;
}

.security-warning strong {
  font-size: 13px;
}

.security-warning p {
  margin: 6px 0 0;
  font-size: 12px;
  line-height: 1.6;
}

.permission-summary {
  padding: 22px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
}

.permission-summary h3 {
  margin: 0 0 20px;
  font-size: 15px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 15px;
}

.summary-item {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.summary-item span {
  color: #64748b;
  font-size: 12px;
}

.summary-item strong {
  color: #172033;
  font-size: 26px;
  font-weight: 700;
}

@media (max-width: 768px) {

  .permission-grid {
    grid-template-columns: 1fr;
  }

  .summary-grid {
    grid-template-columns: 1fr;
  }

  .group-header {
    padding: 15px;
  }

  .permission-toolbar {
    flex-wrap: wrap;
  }

}


.permission-checkbox {
  appearance: none;
  display: inline-flex !important;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  min-width: 20px;
  padding: 0;
  border: 1.5px solid #64748b;
  border-radius: 4px;
  background: #ffffff;
  color: #ffffff;
  cursor: pointer;
  font-size: 14px;
  font-weight: 700;
  opacity: 1;
  visibility: visible;
}

.permission-checkbox.checked {
  background: #172033;
  border-color: #172033;
}

.permission-checkbox:disabled {
  background: #e2e8f0;
  border-color: #cbd5e1;
  cursor: not-allowed;
}

.permission-checkbox:focus-visible {
  outline: 2px solid #2563eb;
  outline-offset: 3px;
}

</style>