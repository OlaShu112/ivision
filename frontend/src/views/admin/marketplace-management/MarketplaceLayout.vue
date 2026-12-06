<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const pageTitle = computed(() =>
  route.meta.title || 'Marketplace Overview'
)
</script>

<template>
  <section class="marketplace-layout">

    <header class="marketplace-header">

      <div class="marketplace-eyebrow">
        IVISION MARKETPLACE
      </div>

      <h1>Marketplace Management</h1>

      <p>
        Manage storefronts, merchants, products,
        inventory and marketplace operations
        across the IVISION platform.
      </p>

    </header>

    <nav
      class="marketplace-navigation"
      aria-label="Marketplace Management"
    >

      <!-- Marketplace Overview -->

      <RouterLink
        to="/admin/marketplace/overview"
        class="marketplace-nav-link"
      >
        Marketplace Overview
      </RouterLink>

      <!-- Marketplace Activity -->

      <RouterLink
        to="/admin/marketplace/activity"
        class="marketplace-nav-link"
      >
        Marketplace Activity
      </RouterLink>

      <!-- Storefront Management -->

      <RouterLink
        to="/admin/marketplace/storefronts"
        class="marketplace-nav-link"
        active-class="active"
      >
        Storefront Management
      </RouterLink>

      <!-- Merchant Management -->

      <RouterLink
          to="/admin/marketplace/merchants"
          class="marketplace-nav-link"
          active-class="active"
        >
          Merchant Management
        </RouterLink>

        <RouterLink
          to="/admin/marketplace/business-categories"
          class="marketplace-nav-link"
          active-class="active"
        >
          Business Categories
        </RouterLink>


        <RouterLink
          to="/admin/marketplace/merchant-verification"
          class="marketplace-nav-link"
          active-class="active"
        >
          Merchant Verification
        </RouterLink>


      <!-- Product Catalogue -->

      <RouterLink
        to="/admin/marketplace/products"
        class="marketplace-nav-link"
        active-class="active"
      >
        Product Catalogue
      </RouterLink>

      <!-- Product Approvals -->

      <RouterLink
        to="/admin/marketplace/product-approvals"
        class="marketplace-nav-link"
        active-class="active"
      >
        Product Approvals
      </RouterLink>


      <!-- Product Image Management -->

      <RouterLink
        to="/admin/marketplace/product-images"
        class="marketplace-nav-link"
        active-class="active"
      >
        Product Image Management
      </RouterLink>


      <!-- Product Variant Management -->

      <RouterLink
        to="/admin/marketplace/product-variants"
        class="marketplace-nav-link"
        active-class="active"
      >
        Product Variant Management
      </RouterLink>

      <!-- Inventory Management -->

      <RouterLink
        to="/admin/marketplace/inventory"
        class="marketplace-nav-link"
        active-class="active"
      >
        Inventory Management
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/inventory/adjustments"
        class="marketplace-nav-link"
        active-class="active"
      >
        Stock Adjustments
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/inventory/movements"
        class="marketplace-nav-link"
        active-class="active"
      >
        Inventory Movement History
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/commerce/pricing"
        class="marketplace-nav-link"
        active-class="active"
      >
        Pricing Management
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/commerce/promotions"
        class="marketplace-nav-link"
        active-class="active"
      >
        Promotions and Discounts
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/commerce/orders"
        class="marketplace-nav-link"
        active-class="active"
      >
        Order Management
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/commerce/returns"
        class="marketplace-nav-link"
        active-class="active"
      >
        Returns Management
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/commerce/refunds"
        class="marketplace-nav-link"
        active-class="active"
      >
        Refund Management
      </RouterLink>


      <RouterLink
        to="/admin/marketplace/commerce/reviews"
        class="marketplace-nav-link"
        active-class="active"
      >
        Reviews and Ratings
      </RouterLink>

    </nav>

    <div class="marketplace-breadcrumb">

      <span>Administration</span>

      <span>/</span>

      <span>Marketplace Management</span>

      <span>/</span>

      <strong>{{ pageTitle }}</strong>

    </div>

    <main class="marketplace-content">

      <RouterView />

    </main>

  </section>
</template>

<style scoped>

.marketplace-layout {
  display: flex;
  flex-direction: column;
  gap: 24px;
  width: 100%;
  min-width: 0;
}

.marketplace-header {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.marketplace-eyebrow {
  color: var(--text-muted, #64748b);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 1.4px;
}

.marketplace-header h1 {
  margin: 0;
  color: var(--text-primary, #0f172a);
  font-size: 28px;
  font-weight: 700;
  letter-spacing: -0.8px;
}

.marketplace-header p {
  margin: 0;
  color: var(--text-muted, #64748b);
  font-size: 14px;
  line-height: 1.7;
}

.marketplace-navigation {
  display: flex;
  align-items: center;
  gap: 6px;
  overflow-x: auto;
  border-bottom: 1px solid var(--border-color, #e2e8f0);
}

.marketplace-nav-link,
.marketplace-nav-disabled {
  display: inline-flex;
  align-items: center;
  padding: 14px 16px;
  white-space: nowrap;
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
  border-bottom: 2px solid transparent;
}

.marketplace-nav-link {
  color: var(--text-secondary, #475569);
  transition: color 0.2s, border-color 0.2s;
}

.marketplace-nav-link:hover {
  color: var(--text-primary, #0f172a);
}

.marketplace-nav-link.router-link-active,
.marketplace-nav-link.active {
  color: var(--text-primary, #0f172a);
  border-bottom-color: currentColor;
  font-weight: 600;
}

.marketplace-nav-disabled {
  color: var(--text-muted, #94a3b8);
  opacity: 0.65;
  cursor: default;
}

.marketplace-breadcrumb {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 9px;
  font-size: 12px;
  color: var(--text-muted, #64748b);
}

.marketplace-breadcrumb strong {
  color: var(--text-primary, #0f172a);
  font-weight: 600;
}

.marketplace-content {
  width: 100%;
  min-width: 0;
}

@media (max-width: 768px) {
  .marketplace-layout {
    gap: 18px;
  }

  .marketplace-header h1 {
    font-size: 23px;
  }

  .marketplace-nav-link,
  .marketplace-nav-disabled {
    padding: 12px;
  }
}

</style>