<script setup>
const extensions = [
  {
    extension: '.com',
    title: 'The global standard',
    description: 'A recognised online identity for businesses and brands.',
  },
  {
    extension: '.co.uk',
    title: 'Your British identity',
    description: 'Establish your presence in the United Kingdom.',
  },
  {
    extension: '.net',
    title: 'Built for innovation',
    description: 'A distinctive address for technology and digital businesses.',
  },
  {
    extension: '.org',
    title: 'Make an impact',
    description: 'Connect your organisation with its purpose and community.',
  },
  {
    extension: '.store',
    title: 'Built for commerce',
    description: 'Give your online store a memorable digital identity.',
  },
  {
    extension: '.shop',
    title: 'Made for retail',
    description: 'An unmistakable address for your shopping experience.',
  },
]
</script>

<template>
  <section class="domain-section">
    <div class="domain-container">
      <div class="domain-heading">
        <span class="domain-eyebrow">POPULAR EXTENSIONS</span>
        <h2>Discover your perfect domain</h2>
        <p>Choose an extension that reflects your ambitions.</p>
      </div>

      <div class="domain-grid domain-grid-three">
        <article
          v-for="item in extensions"
          :key="item.extension"
          class="domain-card"
        >
          <div class="domain-extension">
            {{ item.extension }}
          </div>

          <h3>{{ item.title }}</h3>
          <p>{{ item.description }}</p>

          <div class="domain-price-pending">
            Pricing pending registrar integration
          </div>

          <RouterLink
            :to="{
              name: 'platform-domain-search',
              query: { extension: item.extension },
            }"
            class="domain-button domain-button-outline"
          >
            Find a {{ item.extension }} domain
          </RouterLink>
        </article>
      </div>
    </div>
  </section>
</template>
