<script setup>
import { Percent, LayoutTemplate, CalendarDays } from 'lucide-vue-next'

const promotions = [
  {
    icon: Percent,
    title: 'Domain promotions',
    description: 'Discover selected registration offers when available.',
  },
  {
    icon: LayoutTemplate,
    title: 'Domain and template offers',
    description: 'Combine your domain with a professional website design.',
  },
  {
    icon: CalendarDays,
    title: 'Multi-year registration',
    description: 'Register your domain for longer where supported.',
  },
]
</script>

<template>
  <section class="domain-section domain-section-muted">
    <div class="domain-container">
      <div class="domain-heading">
        <span class="domain-eyebrow">IVISION OFFERS</span>
        <h2>Discover more ways to save</h2>
        <p>Explore our planned domain purchasing options.</p>
      </div>

      <div class="domain-grid domain-grid-three">
        <article
          v-for="item in promotions"
          :key="item.title"
          class="domain-card"
        >
          <component :is="item.icon" :size="30" />
          <h3>{{ item.title }}</h3>
          <p>{{ item.description }}</p>
        </article>
      </div>
    </div>
  </section>
</template>
