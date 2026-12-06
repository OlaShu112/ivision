<script setup>

import {
  ArrowLeft,
  RefreshCw,
  UserRound,
} from 'lucide-vue-next'

defineProps({

  title: {
    type: String,
    required: true,
  },

  description: {
    type: String,
    default: '',
  },

  employee: {
    type: Object,
    default: null,
  },

  navigation: {
    type: Array,
    default: () => [],
  },

  loading: {
    type: Boolean,
    default: false,
  },

})

defineEmits(['refresh'])

</script>

<template>

  <header class="iv-access-heading">

    <div>

      <RouterLink
        to="/admin/access/users"
        class="iv-access-back"
      >

        <ArrowLeft :size="16" />

        Employee Management

      </RouterLink>

      <h2>{{ title }}</h2>

      <p>{{ description }}</p>

    </div>

    <div class="iv-access-actions">

      <button
        type="button"
        class="iv-access-button"
        :disabled="loading"
        @click="$emit('refresh')"
      >

        <RefreshCw
          :size="17"
          :class="{ 'iv-access-spin': loading }"
        />

        Refresh

      </button>

    </div>

  </header>

  <article
    v-if="employee"
    class="iv-access-profile"
  >

    <div class="iv-access-avatar">

      <UserRound :size="30" />

    </div>

    <div class="iv-access-profile-info">

      <h3>{{ employee.name }}</h3>

      <p>{{ employee.email }}</p>

      <small>

        {{ employee.employee_reference }}

        ·

        {{ employee.job_title }}

      </small>

    </div>

    <span
      class="iv-access-badge"
      :class="employee.status"
    >

      {{ employee.status }}

    </span>

  </article>

  <nav
    class="iv-access-navigation"
    aria-label="Employee access navigation"
  >

    <RouterLink
      v-for="item in navigation"
      :key="item.path"
      :to="item.path"
    >

      {{ item.label }}

    </RouterLink>

  </nav>

</template>