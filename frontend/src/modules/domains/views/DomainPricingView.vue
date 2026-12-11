<script setup>
import DomainPricingTable from '../components/DomainPricingTable.vue'
import DomainFAQ from '../components/DomainFAQ.vue'
import '../styles/domains.css'
</script>

<template>
  <div class="ivision-domains">
    <section class="domain-hero">
      <div class="domain-container">
        <span class="domain-eyebrow">IVISION DOMAIN PRICING</span>
        <h1>Discover the right domain for your business.</h1>
        <p>Compare popular domain extensions in one place.</p>

        <RouterLink
          to="/domains"
          class="domain-button domain-button-white"
        >
          Find Your Domain
        </RouterLink>
      </div>
    </section>

    <DomainPricingTable />
    <DomainFAQ />
  </div>
</template>
