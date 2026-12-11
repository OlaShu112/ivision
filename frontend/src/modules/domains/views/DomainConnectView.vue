<script setup>
import '../styles/domains.css'
</script>

<template>
  <div class="ivision-domains">
    <section class="domain-hero">
      <div class="domain-container">
        <span class="domain-eyebrow">IVISION DOMAIN CONNECTION</span>
        <h1>Your domain. Your website.</h1>
        <p>Connect your existing domain to your IVISION website.</p>
      </div>
    </section>

    <section class="domain-section">
      <div class="domain-container">
        <div class="domain-heading">
          <h2>How domain connection will work</h2>
        </div>

        <div class="domain-grid domain-grid-three">
          <article class="domain-card">
            <div class="domain-extension">01</div>
            <h3>Add your domain</h3>
            <p>Enter your existing domain in your website dashboard.</p>
          </article>

          <article class="domain-card">
            <div class="domain-extension">02</div>
            <h3>Verify ownership</h3>
            <p>Complete the required domain and DNS verification.</p>
          </article>

          <article class="domain-card">
            <div class="domain-extension">03</div>
            <h3>Publish your website</h3>
            <p>Publish after your subscription, domain and SSL checks are complete.</p>
          </article>
        </div>

        <div class="domain-notice">
          Custom domain connection is currently under development.
          No DNS changes will be made from this page.
        </div>

        <div class="domain-actions">
          <RouterLink to="/#templates" class="domain-button">
            Explore Website Templates
          </RouterLink>
        </div>
      </div>
    </section>
  </div>
</template>
