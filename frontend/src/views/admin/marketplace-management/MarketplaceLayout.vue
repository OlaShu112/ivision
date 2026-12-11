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
  flex-wrap: wrap;
  gap: 10px;
  padding: 16px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  width: 100%;
  box-sizing: border-box;
}

.marketplace-nav-link,
.marketplace-nav-disabled {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 16px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 7px;
  color: #475569;
  white-space: nowrap;
  font-size: 13px;
  font-weight: 600;
  text-decoration: none;
  transition:
    background-color 0.2s ease,
    color 0.2s ease,
    border-color 0.2s ease;
}

.marketplace-nav-link:hover,
.marketplace-nav-link.router-link-active,
.marketplace-nav-link.router-link-exact-active,
.marketplace-nav-link.active {
  background: #142033;
  color: #ffffff;
  border-color: #142033;
}

.marketplace-nav-link:focus-visible {
  outline: 2px solid #142033;
  outline-offset: 3px;
}

.marketplace-nav-disabled {
  background: #f8fafc;
  color: #94a3b8;
  opacity: 0.65;
  cursor: not-allowed;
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