<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { ChevronDown, Search, Tags, Link2 } from 'lucide-vue-next'

const emit = defineEmits(['navigate'])
const opened = ref(false)
const navigation = ref(null)
const trigger = ref(null)

function close() {
  opened.value = false
}

function navigate() {
  close()
  emit('navigate')
}

function outside(event) {
  if (!navigation.value?.contains(event.target)) {
    close()
  }
}

function escape(event) {
  if (event.key === 'Escape' && opened.value) {
    close()
    trigger.value?.focus()
  }
}

onMounted(() => {
  document.addEventListener('pointerdown', outside)
  document.addEventListener('keydown', escape)
})

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', outside)
  document.removeEventListener('keydown', escape)
})
</script>

<template>
  <div ref="navigation" class="domain-navigation">
    <button
      ref="trigger"
      type="button"
      class="domain-trigger"
      :aria-expanded="opened"
      aria-controls="ivision-domain-menu"
      @click="opened = !opened"
    >
      Domains
      <ChevronDown :size="15" />
    </button>

    <div
      v-if="opened"
      id="ivision-domain-menu"
      class="domain-dropdown"
    >
      <RouterLink to="/domains" @click="navigate">
        <Search :size="20" />
        <span>
          <strong>Domain Name Search</strong>
          <small>Find your perfect domain name</small>
        </span>
      </RouterLink>

      <RouterLink to="/domains/pricing" @click="navigate">
        <Tags :size="20" />
        <span>
          <strong>Domain Prices</strong>
          <small>Explore extensions and pricing</small>
        </span>
      </RouterLink>

      <RouterLink to="/domains/connect" @click="navigate">
        <Link2 :size="20" />
        <span>
          <strong>Connect Your Domain</strong>
          <small>Use your existing domain</small>
        </span>
      </RouterLink>
    </div>
  </div>
</template>

<style scoped>
.domain-navigation {
  position: relative;
}

.domain-trigger {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 0;
  border: 0;
  background: transparent;
  color: #344054;
  font: inherit;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
}

.domain-trigger:hover {
  color: #315fc5;
}

.domain-trigger:focus-visible {
  outline: 3px solid #315fc5;
  outline-offset: 5px;
}

.domain-dropdown {
  position: absolute;
  top: calc(100% + 24px);
  left: 0;
  width: 310px;
  padding: 10px;
  border: 1px solid #e4e7ec;
  border-radius: 10px;
  background: #fff;
  box-shadow: 0 15px 40px #1420331a;
  z-index: 110;
}

.domain-dropdown a {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  padding: 15px;
  border-radius: 7px;
  color: #142033;
  text-decoration: none;
}

.domain-dropdown a:hover {
  background: #f2f4f7;
}

.domain-dropdown span {
  display: grid;
  gap: 5px;
}

.domain-dropdown strong {
  font-size: 14px;
  font-weight: 600;
}

.domain-dropdown small {
  color: #667085;
  font-size: 12px;
  white-space: normal;
}

@media (max-width: 1250px) {
  .domain-trigger {
    width: 100%;
    justify-content: space-between;
  }

  .domain-dropdown {
    position: static;
    width: 100%;
    margin-top: 15px;
    box-shadow: none;
  }
}
</style>
