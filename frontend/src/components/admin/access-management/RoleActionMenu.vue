<script setup>
import { computed, ref } from 'vue'

import {
  MoreHorizontal,
  Eye,
  Pencil,
  Copy,
  ShieldCheck,
  Users,
  History,
  Activity,
  CheckCircle2,
  Ban,
  Archive,
} from 'lucide-vue-next'

const props = defineProps({
  role: {
    type: Object,
    required: true,
  },

  disabled: {
    type: Boolean,
    default: false,
  },
})

const emit = defineEmits(['action'])

const menu = ref(null)

const protectedRole = computed(() => {
  return Boolean(
    props.role.is_system ||
    props.role.is_protected
  )
})

const archived = computed(() => {
  return props.role.status === 'archived'
})

const editable = computed(() => {
  return !protectedRole.value && !archived.value
})

const actions = computed(() => [
  {
    key: 'view',
    label: 'View role',
    icon: Eye,
    visible: true,
  },

  {
    key: 'edit',
    label: 'Edit role',
    icon: Pencil,
    visible: editable.value,
  },

  {
    key: 'duplicate',
    label: 'Duplicate role',
    icon: Copy,
    visible: editable.value,
  },

  {
    key: 'permissions',
    label: editable.value
      ? 'Manage permissions'
      : 'View permissions',
    icon: ShieldCheck,
    visible: true,
  },

  {
    key: 'users',
    label: 'Assigned users',
    icon: Users,
    visible: true,
  },

  {
    key: 'impact',
    label: 'Permission impact',
    icon: Activity,
    visible: true,
  },

  {
    key: 'history',
    label: 'Role history',
    icon: History,
    visible: true,
  },

  {
    key: 'activate',
    label: 'Activate role',
    icon: CheckCircle2,
    visible:
      editable.value &&
      ['draft', 'inactive'].includes(
        props.role.status
      ),
    tone: 'success',
    separated: true,
  },

  {
    key: 'deactivate',
    label: 'Deactivate role',
    icon: Ban,
    visible:
      editable.value &&
      props.role.status === 'active',
    tone: 'danger',
    separated: true,
  },

  {
    key: 'archive',
    label: 'Archive role',
    icon: Archive,
    visible:
      editable.value &&
      ['draft', 'inactive'].includes(
        props.role.status
      ),
    tone: 'danger',
  },
].filter(action => action.visible))

function closeMenu() {
  if (menu.value) {
    menu.value.open = false
  }
}

function selectAction(action) {
  if (props.disabled) {
    return
  }

  closeMenu()

  emit('action', {
    action: action.key,
    role: props.role,
  })
}

function handleFocusOut(event) {
  if (
    menu.value &&
    !menu.value.contains(event.relatedTarget)
  ) {
    closeMenu()
  }
}
</script>

<template>
  <details
    ref="menu"
    class="role-action-menu"
    @keydown.esc.stop="closeMenu"
    @focusout="handleFocusOut"
  >

    <summary
      class="role-action-trigger"
      :aria-label="`Actions for ${role.name}`"
      :aria-disabled="disabled"
      @click="disabled && $event.preventDefault()"
    >
      <MoreHorizontal :size="19" />
    </summary>

    <div class="role-action-dropdown">

      <div class="role-action-heading">
        Role actions
      </div>

      <button
        v-for="action in actions"
        :key="action.key"
        type="button"
        class="role-action-item"
        :class="[
          action.tone
            ? `role-action-item--${action.tone}`
            : '',
          {
            'role-action-item--separated':
              action.separated,
          },
        ]"
        :disabled="disabled"
        @click="selectAction(action)"
      >
        <component
          :is="action.icon"
          :size="15"
          aria-hidden="true"
        />

        <span>{{ action.label }}</span>
      </button>

    </div>

  </details>
</template>

<style scoped>
.role-action-menu {
  position: relative;
  display: inline-block;
  text-align: left;
}

.role-action-trigger {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 34px;
  height: 34px;
  border: 1px solid #e5e7eb;
  border-radius: 7px;
  background: #ffffff;
  color: #475569;
  cursor: pointer;
  list-style: none;
}

.role-action-trigger::-webkit-details-marker {
  display: none;
}

.role-action-trigger:hover {
  background: #f8fafc;
}

.role-action-trigger:focus-visible {
  outline: 2px solid #64748b;
  outline-offset: 2px;
}

.role-action-trigger[aria-disabled="true"] {
  opacity: 0.5;
  cursor: not-allowed;
}

.role-action-dropdown {
  position: absolute;
  right: 0;
  top: calc(100% + 6px);
  z-index: 100;
  min-width: 210px;
  padding: 5px;
  border: 1px solid #e5e7eb;
  border-radius: 9px;
  background: #ffffff;
  box-shadow: 0 10px 30px rgb(15 23 42 / 12%);
}

.role-action-heading {
  padding: 9px 10px;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #64748b;
}

.role-action-item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  padding: 10px;
  border: 0;
  border-radius: 5px;
  background: transparent;
  color: #334155;
  font-family: inherit;
  font-size: 12px;
  text-align: left;
  cursor: pointer;
}

.role-action-item:hover {
  background: #f1f5f9;
}

.role-action-item:focus-visible {
  outline: 2px solid #64748b;
  outline-offset: -2px;
}

.role-action-item--success {
  color: #166534;
}

.role-action-item--danger {
  color: #b91c1c;
}

.role-action-item--separated {
  margin-top: 5px;
  border-top: 1px solid #e5e7eb;
  padding-top: 12px;
}

.role-action-item:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
</style>