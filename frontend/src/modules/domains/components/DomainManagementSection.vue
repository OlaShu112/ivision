<script setup>
import {
  Globe,
  ShieldCheck,
  Bell,
  Settings,
} from 'lucide-vue-next'

const features = [
  {
    icon: Globe,
    title: 'Your domain. Your identity.',
    description: 'Register domains independently of website subscriptions.',
  },
  {
    icon: Settings,
    title: 'Centralised domain management',
    description: 'Manage your registered domains and supported DNS settings.',
  },
  {
    icon: ShieldCheck,
    title: 'Privacy and security',
    description: 'Access eligible domain privacy and security services.',
  },
  {
    icon: Bell,
    title: 'Renewal management',
    description: 'Track expiration dates and receive renewal reminders.',
  },
]
</script>

<template>
  <section class="domain-section">
    <div class="domain-container">
      <div class="domain-heading">
        <span class="domain-eyebrow">DOMAIN MANAGEMENT</span>
        <h2>Complete control of your online identity</h2>
        <p>Discover our planned domain management capabilities.</p>
      </div>

      <div class="domain-grid domain-grid-two">
        <article
          v-for="item in features"
          :key="item.title"
          class="domain-feature"
        >
          <component :is="item.icon" :size="30" />

          <div>
            <h3>{{ item.title }}</h3>
            <p>{{ item.description }}</p>
          </div>
        </article>
      </div>
    </div>
  </section>
</template>
