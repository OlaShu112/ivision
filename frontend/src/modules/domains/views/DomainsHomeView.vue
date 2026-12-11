<script setup>
import DomainSearchHero from '../components/DomainSearchHero.vue'
import FeaturedDomains from '../components/FeaturedDomains.vue'
import DomainBenefits from '../components/DomainBenefits.vue'
import DomainPricingTable from '../components/DomainPricingTable.vue'
import DomainPromotions from '../components/DomainPromotions.vue'
import DomainManagementSection from '../components/DomainManagementSection.vue'
import DomainWebsiteSection from '../components/DomainWebsiteSection.vue'
import DomainFAQ from '../components/DomainFAQ.vue'

import '../styles/domains.css'
</script>

<template>
  <div class="ivision-domains">
    <DomainSearchHero />
    <FeaturedDomains />
    <DomainBenefits />
    <DomainPricingTable />
    <DomainPromotions />
    <DomainManagementSection />
    <DomainWebsiteSection />
    <DomainFAQ />

    <section class="domain-section domain-section-muted">
      <div class="domain-container domain-heading">
        <h2>Your next big idea starts here.</h2>
        <p>Discover your domain and begin your journey with IVISION.</p>

        <RouterLink
          to="/domains/search"
          class="domain-button"
        >
          Find Your Domain
        </RouterLink>
      </div>
    </section>
  </div>
</template>
