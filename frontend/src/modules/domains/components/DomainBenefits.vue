<script setup>
import { Tags, Settings, Link2 } from 'lucide-vue-next'

const benefits = [
  {
    icon: Tags,
    title: 'Transparent domain pricing',
    description: 'Compare registration and renewal costs before purchasing.',
  },
  {
    icon: Settings,
    title: 'Simple domain management',
    description: 'Manage your domain portfolio through one IVISION account.',
  },
  {
    icon: Link2,
    title: 'Seamless website connection',
    description: 'Connect your domain to your business website when you are ready.',
  },
]
</script>

<template>
  <section class="domain-section domain-section-muted">
    <div class="domain-container">
      <div class="domain-heading">
        <span class="domain-eyebrow">THE IVISION EXPERIENCE</span>
        <h2>More than just a domain name</h2>
        <p>Our planned domain services are designed around your needs.</p>
      </div>

      <div class="domain-grid domain-grid-three">
        <article
          v-for="item in benefits"
          :key="item.title"
          class="domain-benefit"
        >
          <component :is="item.icon" :size="32" />
          <h3>{{ item.title }}</h3>
          <p>{{ item.description }}</p>
        </article>
      </div>
    </div>
  </section>
</template>
