import {
  createRouter,
  createWebHistory,
} from 'vue-router'

import { useAuthStore } from '@/stores/auth'
import { useEmployeeAuthStore } from '@/stores/employeeAuth'

/**
 * IVISION — Vue Router
 *
 * Supports:
 * - IVISION public platform
 * - Independent business registration
 * - Independent portal authentication
 * - Made Exclusif existing seller storefront
 * - Independent business storefronts
 * - Business-specific customer authentication
 * - Customer accounts and checkout
 * - Password recovery
 * - Independent seller portal
 * - Independent website theme management
 * - Dedicated administration portal
 * - Administrator analytics
 * - Administrator business management
 * - Administrator platform branding
 * - Administrator platform settings
 * - Platform customer management
 * - Platform subscription management
 * - Website Template Administration
 * - IVISION Platform Finance
 * - IVISION Platform Communication
 * - International Management
 * - IVISION Access Management
 * - Administrative Role Management
 * - Administrative Role Creation
 * - Administrative Role Details
 * - Administrative Role Editing
 * - Administrative Role Permissions
 * - Administrative Role History
 * - Employee Management
 * - Department Management
 * - Permission Management
 * - Employee Invitations
 * - Independent Employee Authentication
 * - Employee Multi-Factor Authentication
 * - Employee Recovery Codes
 * - Employee Dashboard
 * - System Health
 * - Platform audit logs
 * - Administrator profile management
 */

const routes = [

  /*
  |--------------------------------------------------------------------------
  | IVISION Public Platform
  |--------------------------------------------------------------------------
  */

  {
    path: '/',

    component: () =>
      import('@/layouts/PlatformLayout.vue'),

    meta: {
      layout: 'platform',
    },

    children: [

      {
        path: '',

        name: 'platform-home',

        component: () =>
          import('@/views/platform/PlatformHomeView.vue'),
      },

      {
        path: 'domains',
        name: 'platform-domains',
        component: () =>
          import('@/modules/domains/views/DomainsHomeView.vue'),
      },

      {
        path: 'domains/search',
        name: 'platform-domain-search',
        component: () =>
          import('@/modules/domains/views/DomainSearchView.vue'),
      },

      {
        path: 'domains/pricing',
        name: 'platform-domain-pricing',
        component: () =>
          import('@/modules/domains/views/DomainPricingView.vue'),
      },

      {
        path: 'domains/connect',
        name: 'platform-domain-connect',
        component: () =>
          import('@/modules/domains/views/DomainConnectView.vue'),
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | Independent Business Registration
  |--------------------------------------------------------------------------
  */

  {
    path: '/business/register',

    component: () =>
      import('@/layouts/PortalAuthLayout.vue'),

    meta: {
      layout: 'portal-auth',
      guestOnly: true,
    },

    children: [

      {
        path: '',

        name: 'business-register',

        component: () =>
          import('@/views/onboarding/BusinessRegisterView.vue'),
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | IVISION Employee Invitation Acceptance
  |--------------------------------------------------------------------------
  */

  {
    path: '/employee/accept-invitation',

    name: 'employee.accept-invitation',

    component: () =>
      import(
        '../views/employee/AcceptInvitationView.vue'
      ),

    meta: {

      title: 'Employee Onboarding',

      layout: 'employee-onboarding',

    },
  },

  /*
  |--------------------------------------------------------------------------
  | IVISION Independent Employee Portal
  |--------------------------------------------------------------------------
  |
  | Employee authentication is independent of customer,
  | seller and administrator authentication.
  |
  | Password authentication alone does not provide
  | access to the employee dashboard.
  |
  | Employees must successfully complete MFA and
  | establish a valid server-side employee session.
  |
  */

  {
    path: '/employee',

    component: () =>
      import('@/layouts/EmployeeLayout.vue'),

    meta: {

      layout: 'employee',

      employeePortal: true,

    },

    children: [

      /*
      |--------------------------------------------------------------------------
      | Employee Dashboard
      |--------------------------------------------------------------------------
      */

      {
        path: '',

        name: 'employee.dashboard',

        component: () =>
          import(
            '@/views/employee/EmployeeDashboardView.vue'
          ),

        meta: {

          title: 'Employee Dashboard',

          employeeAuth: true,

        },

      },

      /*
      |--------------------------------------------------------------------------
      | Employee Login
      |--------------------------------------------------------------------------
      */

      {
        path: 'login',

        name: 'employee.login',

        component: () =>
          import(
            '@/views/employee/EmployeeLoginView.vue'
          ),

        meta: {

          title: 'Employee Sign In',

          employeeGuestOnly: true,

        },

      },

      /*
      |--------------------------------------------------------------------------
      | Employee MFA Setup
      |--------------------------------------------------------------------------
      */

      {
        path: 'security/setup',

        name: 'employee.mfa.setup',

        component: () =>
          import(
            '@/views/employee/EmployeeMfaSetupView.vue'
          ),

        meta: {

          title: 'Set Up Multi-Factor Authentication',

          employeeChallenge: 'mfa_setup',

        },

      },

      /*
      |--------------------------------------------------------------------------
      | Employee MFA Verification
      |--------------------------------------------------------------------------
      */

      {
        path: 'security/verify',

        name: 'employee.mfa.verify',

        component: () =>
          import(
            '@/views/employee/EmployeeMfaVerifyView.vue'
          ),

        meta: {

          title: 'Verify Your Identity',

          employeeChallenge: 'mfa_verify',

        },

      },

      /*
      |--------------------------------------------------------------------------
      | Employee Recovery Codes
      |--------------------------------------------------------------------------
      */

      {
        path: 'security/recovery',

        name: 'employee.recovery',

        component: () =>
          import(
            '@/views/employee/EmployeeRecoveryView.vue'
          ),

        meta: {

          title: 'Employee Recovery Codes',

          employeeRecovery: true,

        },

      },

    ],

  },

  /*
  |--------------------------------------------------------------------------
  | Independent Administrator Authentication
  |--------------------------------------------------------------------------
  */

  {
    path: '/admin/login',

    component: () =>
      import('@/layouts/PortalAuthLayout.vue'),

    meta: {
      layout: 'portal-auth',
      guestOnly: true,
    },

    children: [

      {
        path: '',

        name: 'admin-login',

        component: () =>
          import('@/views/PortalLoginView.vue'),
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | Independent Business Authentication
  |--------------------------------------------------------------------------
  */

  {
    path: '/seller/login',

    component: () =>
      import('@/layouts/PortalAuthLayout.vue'),

    meta: {
      layout: 'portal-auth',
      guestOnly: true,
    },

    children: [

      {
        path: '',

        name: 'seller-login',

        component: () =>
          import('@/views/PortalLoginView.vue'),
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | Made Exclusif Existing Seller Storefront
  |--------------------------------------------------------------------------
  |
  | Made Exclusif is an independent business operating
  | on the IVISION platform.
  |
  | Its existing storefront routes must be preserved.
  |
  */

  {
    path: '/made-exclusif',

    name: 'home',

    component: () =>
      import('@/views/HomeView.vue'),
  },

  {
    path: '/shop',

    name: 'shop',

    component: () =>
      import('@/views/ShopView.vue'),
  },

  {
    path: '/product/:slug',

    name: 'product',

    component: () =>
      import('@/views/ProductView.vue'),

    props: true,
  },





  /*
  |--------------------------------------------------------------------------
  | Independent Business Storefronts
  |--------------------------------------------------------------------------
  */

  {
    path: '/s/:store',

    component: () =>
      import('@/layouts/StorefrontLayout.vue'),

    meta: {
      layout: 'storefront',
    },

    children: [

      /*
      |--------------------------------------------------------------------------
      | Business Homepage
      |--------------------------------------------------------------------------
      */

      {
        path: '',

        name: 'store-home',

        component: () =>
          import('@/views/StoreHomeView.vue'),

        props: true,
      },

      /*
      |--------------------------------------------------------------------------
      | Business Shop
      |--------------------------------------------------------------------------
      */

      {
        path: 'shop',

        name: 'store-shop',

        component: () =>
          import('@/views/ShopView.vue'),

        props: true,
      },

      /*
      |--------------------------------------------------------------------------
      | Business Custom Pages
      |--------------------------------------------------------------------------
      */

      {
        path: 'pages/:page',

        name: 'store-page',

        component: () =>
          import('@/views/StorePageView.vue'),

        props: true,
      },

      /*
      |--------------------------------------------------------------------------
      | Business Product Details
      |--------------------------------------------------------------------------
      */

      {
        path: 'product/:slug',

        name: 'store-product',

        component: () =>
          import('@/views/ProductView.vue'),

        props: true,
      },

      /*
      |--------------------------------------------------------------------------
      | Business Customer Login
      |--------------------------------------------------------------------------
      */

      {
        path: 'login',

        name: 'store-login',

        component: () =>
          import('@/views/LoginView.vue'),

        meta: {
          guestOnly: true,
        },
      },

      /*
      |--------------------------------------------------------------------------
      | Business Customer Registration
      |--------------------------------------------------------------------------
      */

      {
        path: 'register',

        name: 'store-register',

        component: () =>
          import('@/views/RegisterView.vue'),

        meta: {
          guestOnly: true,
        },
      },

      /*
      |--------------------------------------------------------------------------
      | Business Password Recovery
      |--------------------------------------------------------------------------
      */

      {
        path: 'forgot-password',

        name: 'store-forgot-password',

        component: () =>
          import('@/views/ForgotPasswordView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Business Password Reset
      |--------------------------------------------------------------------------
      */

      {
        path: 'reset-password',

        name: 'store-reset-password',

        component: () =>
          import('@/views/ResetPasswordView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Business Customer Account
      |--------------------------------------------------------------------------
      */

      {
        path: 'account',

        name: 'store-account',

        component: () =>
          import('@/views/AccountView.vue'),

        meta: {
          auth: true,
        },
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | Shopping Cart and Checkout
  |--------------------------------------------------------------------------
  */

  {
    path: '/cart',

    name: 'cart',

    component: () =>
      import('@/views/CartView.vue'),
  },

  {
    path: '/checkout',

    name: 'checkout',

    component: () =>
      import('@/views/CheckoutView.vue'),
  },

  {
    path: '/order-success',

    name: 'order-success',

    component: () =>
      import('@/views/OrderSuccessView.vue'),
  },

  /*
  |--------------------------------------------------------------------------
  | Made Exclusif Existing Seller Customer Authentication
  |--------------------------------------------------------------------------
  */

  {
    path: '/login',

    name: 'login',

    component: () =>
      import('@/views/LoginView.vue'),

    meta: {
      guestOnly: true,
    },
  },

  {
    path: '/register',

    name: 'register',

    component: () =>
      import('@/views/RegisterView.vue'),

    meta: {
      guestOnly: true,
    },
  },

  /*
  |--------------------------------------------------------------------------
  | Made Exclusif Existing Seller Password Recovery
  |--------------------------------------------------------------------------
  */

  {
    path: '/forgot-password',

    name: 'forgot-password',

    component: () =>
      import('@/views/ForgotPasswordView.vue'),
  },

  {
    path: '/reset-password',

    name: 'reset-password',

    component: () =>
      import('@/views/ResetPasswordView.vue'),
  },

  /*
  |--------------------------------------------------------------------------
  | Made Exclusif Existing Seller Customer Account
  |--------------------------------------------------------------------------
  */

  {
    path: '/account',

    name: 'account',

    component: () =>
      import('@/views/AccountView.vue'),

    meta: {
      auth: true,
    },
  },

  /*
  |--------------------------------------------------------------------------
  | Independent Business Onboarding
  |--------------------------------------------------------------------------
  */

  {
    path: '/open-store',

    component: () =>
      import('@/layouts/BusinessOnboardingLayout.vue'),

    meta: {
      auth: true,
      layout: 'onboarding',
    },

    children: [

      {
        path: '',

        name: 'open-store',

        component: () =>
          import('@/views/OpenStoreView.vue'),
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | Independent IVISION Seller Portal
  |--------------------------------------------------------------------------
  */

  {
    path: '/seller',

    component: () =>
      import('@/layouts/SellerLayout.vue'),

    meta: {
      auth: true,
      layout: 'seller',
    },

    children: [

      /*
      |--------------------------------------------------------------------------
      | Seller Dashboard
      |--------------------------------------------------------------------------
      */

      {
        path: '',

        name: 'seller',

        component: () =>
          import('@/views/SellerView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Independent Website Pages Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'website/pages',

        name: 'seller-website-pages',

        component: () =>
          import('@/views/seller/website/PagesView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Independent Website Theme Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'website/theme',

        name: 'seller-website-theme',

        component: () =>
          import('@/views/seller/website/ThemeEditorView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Independent Website Media Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'website/media',

        name: 'seller-website-media',

        component: () =>
          import('@/views/seller/website/MediaLibraryView.vue'),
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | IVISION Independent Administration Portal
  |--------------------------------------------------------------------------
  |
  | All administration routes inherit authentication
  | and administrator requirements from this parent.
  |
  | Additional module-specific authorisation must
  | be enforced by the Laravel backend.
  |
  */

  {
    path: '/admin',

    component: () =>
      import('@/layouts/AdminLayout.vue'),

    meta: {
      auth: true,
      admin: true,
      layout: 'admin',
    },

    children: [

      /*
      |--------------------------------------------------------------------------
      | Administrator Analytics Dashboard
      |--------------------------------------------------------------------------
      */

      {
        path: '',

        name: 'admin',

        component: () =>
          import('@/views/AdminAnalyticsView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Website Template Administration
      |--------------------------------------------------------------------------
      */

      {
        path: 'website-templates',

        name: 'admin-website-templates',

        component: () =>
          import(
            '@/views/admin/website-templates/TemplateDashboardView.vue'
          ),
      },

      /*
      |--------------------------------------------------------------------------
      | Domain Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'domains',

        component: () =>
          import(
            '@/views/admin/domain-management/DomainManagementLayout.vue'
          ),

        redirect: '/admin/domains/overview',

        children: [

          {
            path: 'overview',
            name: 'admin-domains-overview',
            component: () =>
              import(
                '@/views/admin/domain-management/DomainOverviewView.vue'
              ),
          },

          {
            path: 'extensions',
            name: 'admin-domains-extensions',
            component: () =>
              import(
                '@/views/admin/domain-management/DomainExtensionsView.vue'
              ),
          },

          {
            path: 'pricing',
            name: 'admin-domains-pricing',
            component: () =>
              import(
                '@/views/admin/domain-management/DomainPricingView.vue'
              ),
          },

          {
            path: 'availability',
            name: 'admin-domains-availability',
            component: () =>
              import(
                '@/views/admin/domain-management/DomainAvailabilityView.vue'
              ),
          },

          {
            path: 'registrars',
            name: 'admin-domains-registrars',
            component: () =>
              import(
                '@/views/admin/domain-management/DomainRegistrarView.vue'
              ),
          },

        ],
      },

      /*
      |--------------------------------------------------------------------------
      | Analytics Redirect
      |--------------------------------------------------------------------------
      */

      {
        path: 'analytics',

        name: 'admin-analytics',

        redirect: '/admin',
      },

      /*
      |--------------------------------------------------------------------------
      | Administrator Platform Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'manage',

        name: 'admin-manage',

        component: () =>
          import('@/views/AdminView.vue'),
      },
/*
|--------------------------------------------------------------------------
| IVISION Marketplace Management
|--------------------------------------------------------------------------
*/

{
  path: 'marketplace',

  component: () =>
    import(
      '@/views/admin/marketplace-management/MarketplaceLayout.vue'
    ),

  meta: {
    title: 'Marketplace Management',
    auth: true,
    admin: true,
  },

  children: [
          {
            path: 'commerce/pricing',
            name: 'admin.marketplace.commerce.pricing',
            component: () => import(
              '@/views/admin/marketplace-management/PricingManagementView.vue'
            ),
            meta: {
              title: 'Pricing Management',
            },
          },


          {
            path: 'commerce/promotions',
            name: 'admin.marketplace.commerce.promotions',
            component: () => import(
              '@/views/admin/marketplace-management/PromotionManagementView.vue'
            ),
            meta: {
              title: 'Promotions and Discounts',
            },
          },


          {
            path: 'commerce/orders',
            name: 'admin.marketplace.commerce.orders',
            component: () => import(
              '@/views/admin/marketplace-management/OrderManagementView.vue'
            ),
            meta: {
              title: 'Order Management',
            },
          },


          {
            path: 'commerce/returns',
            name: 'admin.marketplace.commerce.returns',
            component: () => import(
              '@/views/admin/marketplace-management/ReturnManagementView.vue'
            ),
            meta: {
              title: 'Returns Management',
            },
          },


          {
            path: 'commerce/refunds',
            name: 'admin.marketplace.commerce.refunds',
            component: () => import(
              '@/views/admin/marketplace-management/RefundManagementView.vue'
            ),
            meta: {
              title: 'Refund Management',
            },
          },


          {
            path: 'commerce/reviews',
            name: 'admin.marketplace.commerce.reviews',
            component: () => import(
              '@/views/admin/marketplace-management/ReviewManagementView.vue'
            ),
            meta: {
              title: 'Reviews and Ratings',
            },
          },

          {
            path: 'inventory/adjustments',
            name: 'admin.marketplace.inventory.adjustments',
            component: () => import(
              '@/views/admin/marketplace-management/InventoryAdjustmentView.vue'
            ),
            meta: {
              title: 'Stock Adjustments',
            },
          },

          {
            path: 'inventory/movements',
            name: 'admin.marketplace.inventory.movements',
            component: () => import(
              '@/views/admin/marketplace-management/InventoryMovementHistoryView.vue'
            ),
            meta: {
              title: 'Inventory Movement History',
            },
          },

          {
            path: 'product-variants/create',
            name: 'admin.marketplace.product-variants.create',
            component: () => import(
              '@/views/admin/marketplace-management/ProductVariantCreateView.vue'
            ),
            meta: {
              title: 'Create Product Variant',
            },
          },

          {
            path: 'product-variants/:id(\\d+)/edit',
            name: 'admin.marketplace.product-variants.edit',
            component: () => import(
              '@/views/admin/marketplace-management/ProductVariantEditView.vue'
            ),
            meta: {
              title: 'Edit Product Variant',
            },
          },

          {
            path: 'product-images',
            name: 'admin.marketplace.product-images.index',
            component: () => import(
              '@/views/admin/marketplace-management/ProductImageManagementView.vue'
            ),
            meta: {
              title: 'Product Image Management',
            },
          },

          {
            path: 'product-variants',
            name: 'admin.marketplace.product-variants.index',
            component: () => import(
              '@/views/admin/marketplace-management/ProductVariantManagementView.vue'
            ),
            meta: {
              title: 'Product Variant Management',
            },
          },

          {
            path: 'inventory',
            name: 'admin.marketplace.inventory.index',
            component: () => import(
              '@/views/admin/marketplace-management/InventoryManagementView.vue'
            ),
            meta: {
              title: 'Inventory Management',
            },
          },

          {
            path: 'products/create',
            name: 'admin.marketplace.products.create',
            component: () => import(
              '@/views/admin/marketplace-management/ProductCreateView.vue'
            ),
            meta: {
              title: 'Create Product',
            },
          },

          {
            path: 'products/:id(\\d+)/edit',
            name: 'admin.marketplace.products.edit',
            component: () => import(
              '@/views/admin/marketplace-management/ProductEditView.vue'
            ),
            meta: {
              title: 'Edit Product',
            },
          },

          {
            path: 'products/:id(\\d+)',
            name: 'admin.marketplace.products.show',
            component: () => import(
              '@/views/admin/marketplace-management/ProductDetailsView.vue'
            ),
            meta: {
              title: 'Product Details',
            },
          },

          {
            path: 'products',
            name: 'admin.marketplace.products.index',
            component: () => import(
              '@/views/admin/marketplace-management/ProductCatalogueView.vue'
            ),
            meta: {
              title: 'Product Catalogue',
            },
          },

          {
            path: 'product-approvals',
            name: 'admin.marketplace.product-approvals.index',
            component: () => import(
              '@/views/admin/marketplace-management/ProductApprovalView.vue'
            ),
            meta: {
              title: 'Product Approvals',
            },
          },

          {
            path: 'product-categories',
            name: 'admin.marketplace.product-categories.index',
            component: () => import(
              '@/views/admin/marketplace-management/ProductCategoryManagementView.vue'
            ),
            meta: {
              title: 'Product Categories',
            },
          },

          {
            path: 'brands',
            name: 'admin.marketplace.brands.index',
            component: () => import(
              '@/views/admin/marketplace-management/BrandManagementView.vue'
            ),
            meta: {
              title: 'Brand Management',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Business Categories Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'business-categories',

            name: 'admin.marketplace.business-categories.index',

            component: () => import(
              '@/views/admin/marketplace-management/BusinessCategoryManagementView.vue'
            ),

            meta: {
              title: 'Business Categories Management',
            },
          },


          /*
          |--------------------------------------------------------------------------
          | Merchant Lifecycle Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'merchants/:id(\\d+)/lifecycle',

            name: 'admin.marketplace.merchants.lifecycle',

            component: () => import(
              '@/views/admin/marketplace-management/MerchantLifecycleView.vue'
            ),

            meta: {
              title: 'Merchant Lifecycle Management',
            },
          },


          /*
          |--------------------------------------------------------------------------
          | Central Merchant Verification Queue
          |--------------------------------------------------------------------------
          */

          {
            path: 'merchant-verification',

            name: 'admin.marketplace.merchant-verification.queue',

            component: () => import(
              '@/views/admin/marketplace-management/MerchantVerificationQueueView.vue'
            ),

            meta: {
              title: 'Merchant Verification Queue',
            },
          },


          /*
          |--------------------------------------------------------------------------
          | Merchant Verification
          |--------------------------------------------------------------------------
          */

          {
            path: 'merchants/:id(\\d+)/verification',

            name: 'admin.marketplace.merchants.verification',

            component: () => import(
              '@/views/admin/marketplace-management/MerchantVerificationView.vue'
            ),

            meta: {
              title: 'Merchant Verification',
            },
          },


          /*
          |--------------------------------------------------------------------------
          | Marketplace Merchant Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'merchants',
            name: 'admin.marketplace.merchants.index',
            component: () => import(
              '@/views/admin/marketplace-management/MerchantManagementView.vue'
            ),
            meta: {
              title: 'Merchant Management',
            },
          },

          {
            path: 'merchants/:id(\\d+)',
            name: 'admin.marketplace.merchants.show',
            component: () => import(
              '@/views/admin/marketplace-management/MerchantDetailsView.vue'
            ),
            meta: {
              title: 'Merchant Details',
            },
          },

          {
            path: 'merchants/:id(\\d+)/edit',
            name: 'admin.marketplace.merchants.edit',
            component: () => import(
              '@/views/admin/marketplace-management/MerchantEditView.vue'
            ),
            meta: {
              title: 'Edit Merchant Profile',
            },
          },



    /*
    |--------------------------------------------------------------------------
    | Marketplace Default Route
    |--------------------------------------------------------------------------
    */

    {
      path: '',

      redirect: '/admin/marketplace/overview',
    },
/*
|--------------------------------------------------------------------------
| Marketplace Storefront Management
|--------------------------------------------------------------------------
*/

{
  path: 'storefronts',

  name: 'admin.marketplace.storefronts.index',

  component: () => import(
    '@/views/admin/marketplace-management/StorefrontManagementView.vue'
  ),

  meta: {
    title: 'Storefront Management',
  },
},

/*
|--------------------------------------------------------------------------
| Create Storefront
|--------------------------------------------------------------------------
*/

{
  path: 'storefronts/create',

  name: 'admin.marketplace.storefronts.create',

  component: () => import(
    '@/views/admin/marketplace-management/StorefrontCreateView.vue'
  ),

  meta: {
    title: 'Create Storefront',
  },
},

/*
|--------------------------------------------------------------------------
| Storefront Details
|--------------------------------------------------------------------------
*/

{
  path: 'storefronts/:id(\\d+)',

  name: 'admin.marketplace.storefronts.show',

  component: () => import(
    '@/views/admin/marketplace-management/StorefrontDetailsView.vue'
  ),

  meta: {
    title: 'Storefront Details',
  },
},

/*
|--------------------------------------------------------------------------
| Edit Storefront
|--------------------------------------------------------------------------
*/

{
  path: 'storefronts/:id(\\d+)/edit',

  name: 'admin.marketplace.storefronts.edit',

  component: () => import(
    '@/views/admin/marketplace-management/StorefrontEditView.vue'
  ),

  meta: {
    title: 'Edit Storefront',
  },
},
    /*
    |--------------------------------------------------------------------------
    | Marketplace Overview
    |--------------------------------------------------------------------------
    */

    {
      path: 'overview',

      name: 'admin.marketplace.overview',

      component: () =>
        import(
          '@/views/admin/marketplace-management/MarketplaceOverviewView.vue'
        ),

      meta: {
        title: 'Marketplace Overview',
      },
    },

    /*
    |--------------------------------------------------------------------------
    | Marketplace Activity
    |--------------------------------------------------------------------------
    */

    {
      path: 'activity',

      name: 'admin.marketplace.activity',

      component: () =>
        import(
          '@/views/admin/marketplace-management/MarketplaceActivityView.vue'
        ),

      meta: {
        title: 'Marketplace Activity',
      },
    },

  ],
},
      /*
      |--------------------------------------------------------------------------
      | Administrator Business and Store Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'stores',

        name: 'admin-stores',

        component: () =>
          import('@/views/AdminStoresView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Administrator Platform Branding
      |--------------------------------------------------------------------------
      */

      {
        path: 'branding',

        name: 'admin-platform-branding',

        component: () =>
          import('@/views/admin/PlatformBrandingView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Administrator Platform Settings
      |--------------------------------------------------------------------------
      */

      {
        path: 'settings',

        name: 'admin-platform-settings',

        component: () =>
          import('@/views/admin/PlatformSettingsView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Platform Customer Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'customers',

        name: 'admin-platform-customers',

        component: () =>
          import('@/views/admin/CustomersView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Platform Subscription Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'subscriptions',

        name: 'admin-platform-subscriptions',

        component: () =>
          import('@/views/admin/SubscriptionsView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | IVISION Platform Finance
      |--------------------------------------------------------------------------
      */

      {
        path: 'finance',

        component: () =>
          import('@/views/admin/finance/FinanceLayout.vue'),

        children: [

          /*
          |--------------------------------------------------------------------------
          | Finance Settings
          |--------------------------------------------------------------------------
          */

          {
            path: 'settings',

            name: 'admin-finance-settings',

            component: () =>
              import(
                '@/views/admin/finance/FinanceSettingsView.vue'
              ),

            meta: {
              title: 'Finance Settings',
            },
          },



          /*
          |--------------------------------------------------------------------------
          | Finance Overview
          |--------------------------------------------------------------------------
          */

          {
            path: '',

            name: 'admin-finance-overview',

            component: () =>
              import(
                '@/views/admin/finance/FinanceOverviewView.vue'
              ),
          },

          {
            path: 'transactions',

            name: 'admin-finance-transactions',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'transactions',
            },

            meta: {
              title: 'Transactions',
            },
          },


          {
            path: 'invoices',

            name: 'admin-finance-invoices',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'invoices',
            },

            meta: {
              title: 'Invoices',
            },
          },


          {
            path: 'payments',

            name: 'admin-finance-payments',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'payments',
            },

            meta: {
              title: 'Payments',
            },
          },


          {
            path: 'expenses',

            name: 'admin-finance-expenses',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'expenses',
            },

            meta: {
              title: 'Expenses',
            },
          },


          {
            path: 'credit-notes',

            name: 'admin-finance-credit-notes',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'credit-notes',
            },

            meta: {
              title: 'Credit Notes',
            },
          },


          {
            path: 'tax-rates',

            name: 'admin-finance-tax-rates',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'tax-rates',
            },

            meta: {
              title: 'Tax Management',
            },
          },


          {
            path: 'reconciliation',

            name: 'admin-finance-reconciliation',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'reconciliation',
            },

            meta: {
              title: 'Reconciliation',
            },
          },


          {
            path: 'reports',

            name: 'admin-finance-reports',

            component: () =>
              import(
                '@/views/admin/finance/FinanceResourceView.vue'
              ),

            props: {
              resource: 'reports',
            },

            meta: {
              title: 'Reports',
            },
          },


        ],
      },

      /*
      |--------------------------------------------------------------------------
      | IVISION Platform Communication
      |--------------------------------------------------------------------------
      */

      {
        path: 'communication',

        component: () =>
          import(
            '@/views/admin/communication/CommunicationLayout.vue'
          ),

        children: [

          /*
          |--------------------------------------------------------------------------
          | Communication Overview
          |--------------------------------------------------------------------------
          */

          {
            path: '',

            name: 'admin-communication-overview',

            component: () =>
              import(
                '@/views/admin/communication/CommunicationOverviewView.vue'
              ),

            meta: {
              communicationPermission:
                'communication.view',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Communication Resources
          |--------------------------------------------------------------------------
          */

          ...[

            {
              path: 'messages',

              permission:
                'communication.messages.view',
            },

            {
              path: 'templates',

              permission:
                'communication.templates.view',
            },

            {
              path: 'announcements',

              permission:
                'communication.announcements.view',
            },

            {
              path: 'notifications',

              permission:
                'communication.notifications.view',
            },

            {
              path: 'recipients',

              permission:
                'communication.recipients.view',
            },

            {
              path: 'delivery',

              permission:
                'communication.delivery.view',
            },

            {
              path: 'automation',

              permission:
                'communication.automation.view',
            },

            {
              path: 'preferences',

              permission:
                'communication.preferences.view',
            },

            {
              path: 'settings',

              permission:
                'communication.settings.view',
            },

          ].map(item => ({

            path: item.path,

            name: `admin-communication-${item.path}`,

            component: () =>
              import(
                '@/views/admin/communication/CommunicationResourceView.vue'
              ),

            props: {
              resource: item.path,
            },

            meta: {
              communicationPermission:
                item.permission,
            },

          })),

        ],
      },

      /*
      |--------------------------------------------------------------------------
      | International Management
      |--------------------------------------------------------------------------
      */

      {
        path: 'international',

        component: () =>
          import('../layouts/InternationalLayout.vue'),

        children: [

          /*
          |--------------------------------------------------------------------------
          | International Overview
          |--------------------------------------------------------------------------
          */

          {
            path: '',

            name: 'admin.international.overview',

            component: () =>
              import(
                '../views/admin/international/InternationalOverviewView.vue'
              ),

            meta: {
              title: 'International Overview',
            },
          },

        ],
      },

      /*
      |--------------------------------------------------------------------------
      | IVISION Access Management
      |--------------------------------------------------------------------------
      |
      | Administrative identity and access management.
      |
      | Supports:
      | - Role Management
      | - Create New Role
      | - Role Details
      | - Edit Administrative Role
      | - Role Permissions Management
      | - Administrative Role History
      | - Assigned Role Users
      | - Department Management
      | - Employee Management
      | - Permission Management
      | - Employee Invitations
      |
      | Additional security management routes will
      | be registered as their pages are implemented.
      |
      */

      {
        path: 'access',

        component: () =>
          import('../layouts/AccessManagementLayout.vue'),

        children: [

	/*
|--------------------------------------------------------------------------
| IVISION Access Reviews
|--------------------------------------------------------------------------
*/

{
  path: 'reviews',

  name: 'admin.access.reviews',

  component: () => import(
    '../views/admin/access-management/AccessReviewsView.vue'
  ),

  meta: {
    title: 'Access Reviews',
  },
},

          /*
          |--------------------------------------------------------------------------
          | Access Management Default Route
          |--------------------------------------------------------------------------
          */

	/*
|--------------------------------------------------------------------------
| IVISION Employee Details
|--------------------------------------------------------------------------
*/

{
  path: 'users/:id(\\d+)',

  name: 'admin.access.users.show',

  component: () => import(
    '../views/admin/access-management/UserDetailsView.vue'
  ),

  meta: {

    title: 'Employee Details',

  },
},

/*
|--------------------------------------------------------------------------
| IVISION Employee Effective Permissions
|--------------------------------------------------------------------------
*/

{
  path: 'users/:id(\\d+)/permissions',

  name: 'admin.access.users.permissions',

  component: () => import(
    '../views/admin/access-management/UserPermissionsView.vue'
  ),

  meta: {

    title: 'Effective Permissions',

  },
},

/*
|--------------------------------------------------------------------------
| IVISION Employee Access History
|--------------------------------------------------------------------------
*/

{
  path: 'users/:id(\\d+)/activity',

  name: 'admin.access.users.activity',

  component: () => import(
    '../views/admin/access-management/UserActivityView.vue'
  ),

  meta: {

    title: 'Employee Access History',

  },
},

	  /*
|--------------------------------------------------------------------------
| IVISION Employee Role Assignments
|--------------------------------------------------------------------------
*/

{
  path: 'users/:id(\\d+)/roles',

  name: 'admin.access.users.roles',

  component: () => import(
    '../views/admin/access-management/UserRolesView.vue'
  ),

  meta: {

    title: 'Employee Role Assignments',

  },
},

	  /*
|--------------------------------------------------------------------------
| IVISION Sessions Management
|--------------------------------------------------------------------------
*/

{
  path: 'sessions',

  name: 'admin.access.sessions',

  component: () => import(
    '../views/admin/access-management/SessionsView.vue'
  ),

  meta: {

    title: 'Sessions Management',

  },
},

          /*
          |--------------------------------------------------------------------------
          | IVISION Administrative Access Audit Logs
          |--------------------------------------------------------------------------
          */

          {
            path: 'audit-logs',

            name: 'admin.access.audit-logs',

            component: () =>
              import(
                '../views/admin/access-management/AccessAuditLogsView.vue'
              ),

            meta: {
              title: 'Access Audit Logs',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Default Access Management Page
          |--------------------------------------------------------------------------
          */

          {
            path: '',

            redirect: {
              name: 'admin.access.overview',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | IVISION Access Overview
          |--------------------------------------------------------------------------
          */

          {
            path: 'overview',

            name: 'admin.access.overview',

            component: () =>
              import(
                '../views/admin/access-management/AccessOverviewView.vue'
              ),

            meta: {
              title: 'Access Overview',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Role Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'roles',

            name: 'admin.access.roles',

            component: () =>
              import(
                '../views/admin/access-management/RolesView.vue'
              ),

            meta: {
              title: 'Role Management',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Create New Role
          |--------------------------------------------------------------------------
          */

          {
            path: 'roles/create',

            name: 'admin.access.roles.create',

            component: () =>
              import(
                '../views/admin/access-management/CreateRoleView.vue'
              ),

            meta: {
              title: 'Create New Role',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Role Details
          |--------------------------------------------------------------------------
          |
          | Only numeric role identifiers are accepted.
          |
          | Example:
          | /admin/access/roles/1
          |
          */

          {
            path: 'roles/:id(\\d+)',

            name: 'admin.access.roles.show',

            component: () =>
              import(
                '../views/admin/access-management/RoleDetailsView.vue'
              ),

            meta: {
              title: 'Role Details',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Edit Administrative Role
          |--------------------------------------------------------------------------
          */

          {
            path: 'roles/:id(\\d+)/edit',

            name: 'admin.access.roles.edit',

            component: () =>
              import(
                '../views/admin/access-management/EditRoleView.vue'
              ),

            meta: {
              title: 'Edit Role',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Role Permissions Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'roles/:id(\\d+)/permissions',

            name: 'admin.access.roles.permissions',

            component: () =>
              import(
                '../views/admin/access-management/RolePermissionsView.vue'
              ),

            meta: {
              title: 'Manage Role Permissions',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Administrative Role History
          |--------------------------------------------------------------------------
          |
          | Read-only administrative history.
          |
          | Supports:
          | - Role creation history
          | - Role information changes
          | - Permission change history
          | - Role lifecycle history
          | - Administrative change reasons
          | - Previous and updated configurations
          | - Recorded assignment impact
          |
          | Access must be authorised by the Laravel
          | backend using the dedicated history Gate.
          |
          */

          {
            path: 'roles/:id(\\d+)/history',

            name: 'admin.access.roles.history',

            component: () =>
              import(
                '../views/admin/access-management/RoleHistoryView.vue'
              ),

            meta: {
              title: 'Administrative Role History',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Assigned Role Users
          |--------------------------------------------------------------------------
          */

          {
            path: 'roles/:id(\\d+)/users',

            name: 'admin.access.roles.users',

            component: () =>
              import(
                '../views/admin/access-management/RoleUsersView.vue'
              ),

            meta: {
              title: 'Assigned Users',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | Department Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'departments',

            name: 'admin.access.departments',

            component: () =>
              import(
                '../views/admin/access-management/DepartmentsView.vue'
              ),

            meta: {
              title: 'Department Management',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | IVISION Employee Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'users',

            name: 'admin.access.users',

            component: () =>
              import(
                '../views/admin/access-management/UsersView.vue'
              ),

            meta: {
              title: 'User Management',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | IVISION Permission Management
          |--------------------------------------------------------------------------
          */

          {
            path: 'permissions',

            name: 'admin.access.permissions',

            component: () =>
              import(
                '../views/admin/access-management/PermissionsView.vue'
              ),

            meta: {
              title: 'Permission Management',
            },
          },

          /*
          |--------------------------------------------------------------------------
          | IVISION Employee Invitations
          |--------------------------------------------------------------------------
          */

          {
            path: 'invitations',

            name: 'admin.access.invitations',

            component: () =>
              import(
                '../views/admin/access-management/InvitationsView.vue'
              ),

            meta: {
              title: 'Employee Invitations',
            },
          },

        ],
      },

      /*
      |--------------------------------------------------------------------------
      | IVISION System Health
      |--------------------------------------------------------------------------
      */

      {
        path: 'system/health',

        name: 'admin-system-health',

        component: () =>
          import(
            '@/views/admin/system/SystemHealthView.vue'
          ),
      },

      /*
      |--------------------------------------------------------------------------
      | Platform Audit Logs
      |--------------------------------------------------------------------------
      */

      {
        path: 'audit-logs',

        name: 'admin-platform-audit-logs',

        component: () =>
          import('@/views/admin/AuditLogsView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Administrator Profile
      |--------------------------------------------------------------------------
      */

      {
        path: 'profile',

        name: 'admin-profile',

        component: () =>
          import('@/views/AdminProfileView.vue'),
      },

      /*
      |--------------------------------------------------------------------------
      | Unknown Administration Pages
      |--------------------------------------------------------------------------
      */

      {
        path: ':adminPath(.*)*',

        name: 'admin-not-found',

        component: () =>
          import(
            '../views/admin/AdminNotFoundView.vue'
          ),

        meta: {
          title: 'Administration Page Not Found',

          auth: true,

          admin: true,
        },
      },

    ],
  },

  /*
  |--------------------------------------------------------------------------
  | Unknown Pages
  |--------------------------------------------------------------------------
  |
  | The catch-all route must remain after all
  | explicitly registered application routes.
  |
  */

  {
    path: '/:pathMatch(.*)*',

    name: 'not-found',

    component: () =>
      import('@/views/NotFoundView.vue'),
  },

]

/*
|--------------------------------------------------------------------------
| Router Configuration
|--------------------------------------------------------------------------
*/

const router = createRouter({

  history: createWebHistory(),

  routes,

  /*
  |--------------------------------------------------------------------------
  | Scroll Behaviour
  |--------------------------------------------------------------------------
  */

  scrollBehavior(to, from, savedPosition) {

    if (savedPosition) {

      return savedPosition

    }

    if (to.hash) {

      return {

        el: to.hash,

        behavior: 'smooth',

      }

    }

    return {

      top: 0,

    }

  },

})

/*
|--------------------------------------------------------------------------
| Global Navigation Guard
|--------------------------------------------------------------------------
|
| Authentication and role permissions must also
| be enforced by the Laravel backend.
|
| Frontend navigation guards are not a substitute
| for server-side authentication and authorisation.
|
*/

router.beforeEach(async (to) => {

  /*
  |--------------------------------------------------------------------------
  | Independent Employee Authentication
  |--------------------------------------------------------------------------
  */

  if (to.meta.employeePortal === true) {

    const employeeAuth = useEmployeeAuthStore()

    /*
    |--------------------------------------------------------------------------
    | Validate Local Employee Session State
    |--------------------------------------------------------------------------
    */

    const sessionExpiresAt = Date.parse(
      employeeAuth.expiresAt || ''
    )

    const authenticated = Boolean(

      employeeAuth.isAuthenticated &&

      employeeAuth.employee?.role === 'staff' &&

      employeeAuth.employee?.status === 'active' &&

      employeeAuth.mfaVerified === true &&

      employeeAuth.token &&

      employeeAuth.session?.id &&

      Number.isFinite(sessionExpiresAt) &&

      sessionExpiresAt > Date.now()

    )

    /*
    |--------------------------------------------------------------------------
    | Handle Expired Employee Sessions
    |--------------------------------------------------------------------------
    */

    if (employeeAuth.token && !authenticated) {

      const revoked = await employeeAuth.logout()

      return {

        name: 'employee.login',

        query: {

          session: 'expired',

          ...(!revoked
            ? { logout: 'unconfirmed' }
            : {}),

        },

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Preserve Newly Generated Recovery Codes
    |--------------------------------------------------------------------------
    |
    | Recovery codes must be acknowledged before
    | the employee starts another login attempt.
    |
    */

    if (

      employeeAuth.hasRecoveryCodes &&

      !authenticated

    ) {

      if (to.meta.employeeRecovery === true) {

        return true

      }

      return {

        name: 'employee.recovery',

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Redirect Authenticated Employees
    |--------------------------------------------------------------------------
    */

    if (authenticated) {

      /*
      |--------------------------------------------------------------------------
      | Validate Protected Employee Routes
      |--------------------------------------------------------------------------
      */

      if (to.meta.employeeAuth === true) {

        const valid =
          await employeeAuth.validateSession()

        if (valid) {

          return true

        }

        let revoked = true

        if (employeeAuth.token) {

          revoked = await employeeAuth.logout()

        }

        return {

          name: 'employee.login',

          query: {

            session: 'unverified',

            ...(!revoked
              ? { logout: 'unconfirmed' }
              : {}),

          },

        }

      }

      /*
      |--------------------------------------------------------------------------
      | Prevent Access to Authentication Pages
      |--------------------------------------------------------------------------
      */

      return {

        name: 'employee.dashboard',

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Protect Authenticated Employee Pages
    |--------------------------------------------------------------------------
    */

    if (to.meta.employeeAuth === true) {

      return {

        name: 'employee.login',

        query: {

          session: 'required',

        },

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Validate Employee Authentication Challenge
    |--------------------------------------------------------------------------
    */

    const challengeExpiresAt = Date.parse(

      employeeAuth.challengeExpiresAt || ''

    )

    const validChallenge = Boolean(

      employeeAuth.challengeToken &&

      Number.isFinite(challengeExpiresAt) &&

      challengeExpiresAt > Date.now()

    )

    /*
    |--------------------------------------------------------------------------
    | Protect Employee MFA Setup and Verification
    |--------------------------------------------------------------------------
    */

    if (to.meta.employeeChallenge) {

      if (!validChallenge) {

        employeeAuth.clearAuthentication()

        return {

          name: 'employee.login',

          query: {

            challenge: 'expired',

          },

        }

      }

      if (

        employeeAuth.challengePurpose !==

        to.meta.employeeChallenge

      ) {

        if (

          employeeAuth.challengePurpose === 'mfa_setup'

        ) {

          return {

            name: 'employee.mfa.setup',

          }

        }

        if (

          employeeAuth.challengePurpose === 'mfa_verify'

        ) {

          return {

            name: 'employee.mfa.verify',

          }

        }

        employeeAuth.clearAuthentication()

        return {

          name: 'employee.login',

        }

      }

      return true

    }

    /*
    |--------------------------------------------------------------------------
    | Protect Employee Recovery Codes
    |--------------------------------------------------------------------------
    */

    if (to.meta.employeeRecovery === true) {

      return {

        name: 'employee.login',

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Allow Independent Employee Login
    |--------------------------------------------------------------------------
    */

    if (to.meta.employeeGuestOnly === true) {

      return true

    }

    /*
    |--------------------------------------------------------------------------
    | Deny Unrecognised Employee Portal Routes
    |--------------------------------------------------------------------------
    */

    return {

      name: 'employee.login',

    }

  }

  /*
  |--------------------------------------------------------------------------
  | Existing Customer, Seller and Administrator Authentication
  |--------------------------------------------------------------------------
  */

  const auth = useAuthStore()

  /*
  |--------------------------------------------------------------------------
  | Identify Administrator Routes
  |--------------------------------------------------------------------------
  */

  const adminRoute =

    to.path === '/admin'

    || to.path.startsWith('/admin/')

  /*
  |--------------------------------------------------------------------------
  | Identify Seller Routes
  |--------------------------------------------------------------------------
  */

  const sellerRoute =

    to.path === '/seller'

    || to.path.startsWith('/seller/')

  /*
  |--------------------------------------------------------------------------
  | Identify Independent Business Storefront Routes
  |--------------------------------------------------------------------------
  */

  const storefrontRoute =

    to.meta.layout === 'storefront'

    && Boolean(to.params.store)

  /*
  |--------------------------------------------------------------------------
  | Protect Authenticated Pages
  |--------------------------------------------------------------------------
  */

  if (to.meta.auth && !auth.user) {

    /*
    |--------------------------------------------------------------------------
    | Independent Business Customer Authentication
    |--------------------------------------------------------------------------
    */

    if (storefrontRoute) {

      return {

        name: 'store-login',

        params: {

          store: to.params.store,

        },

        query: {

          redirect: to.fullPath,

        },

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Administrator, Seller and Customer Authentication
    |--------------------------------------------------------------------------
    */

    return {

      name: adminRoute

        ? 'admin-login'

        : sellerRoute

          ? 'seller-login'

          : 'login',

      query: {

        redirect: to.fullPath,

      },

    }

  }

  /*
  |--------------------------------------------------------------------------
  | Protect Administrator Routes
  |--------------------------------------------------------------------------
  */

  if (to.name === 'admin-login') {

    if (auth.isAdmin) {

      return {
        name: 'admin',
      }

    }

    return true

  }

  if (to.meta.admin && !auth.isAdmin) {

    return {
      name: 'admin-login',
      query: {
        redirect: to.fullPath,
      },
    }

  }

  /*
  |--------------------------------------------------------------------------
  | Handle Authenticated Business Registration
  |--------------------------------------------------------------------------
  */

  if (

    to.name === 'business-register'

    && auth.user

  ) {

    return auth.isAdmin

      ? {

          name: 'admin',

        }

      : {

          name: 'open-store',

        }

  }

  /*
  |--------------------------------------------------------------------------
  | Redirect Authenticated Users From Guest Pages
  |--------------------------------------------------------------------------
  */

  if (to.meta.guestOnly && auth.user) {

    /*
    |--------------------------------------------------------------------------
    | Preserve Independent Business Context
    |--------------------------------------------------------------------------
    */

    if (storefrontRoute) {

      return {

        name: 'store-account',

        params: {

          store: to.params.store,

        },

      }

    }

    /*
    |--------------------------------------------------------------------------
    | Administrator Authentication
    |--------------------------------------------------------------------------
    */



    /*
    |--------------------------------------------------------------------------
    | Seller Authentication
    |--------------------------------------------------------------------------
    */

    if (to.name === 'seller-login') {

      return auth.isAdmin

        ? {

            name: 'admin',

          }

        : {

            name: 'seller',

          }

    }

    /*
    |--------------------------------------------------------------------------
    | Customer Authentication
    |--------------------------------------------------------------------------
    */

    return auth.isAdmin

      ? {

          name: 'admin',

        }

      : {

          name: 'account',

        }

  }

  /*
  |--------------------------------------------------------------------------
  | Allow Navigation
  |--------------------------------------------------------------------------
  */

  return true

})

/*
|--------------------------------------------------------------------------
| Export Router
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| IVISION Mandatory Subscription Guard
|--------------------------------------------------------------------------
|
| Business approval alone does not grant dashboard access.
| Laravel must confirm an active, paid subscription.
|
*/

router.beforeEach(async (to) => {

  const sellerRoute =
    to.path === '/seller' ||
    to.path.startsWith('/seller/')

  if (!sellerRoute || to.name === 'seller-login') {
    return true
  }

  const auth = useAuthStore()

  if (!auth.user) {
    return {
      name: 'seller-login'
    }
  }

  if (auth.isAdmin) {
    return {
      name: 'admin'
    }
  }

  try {

    const { api } = await import('@/api/http')

    const response = await api('/my-store')

    if (
      response?.store?.status !== 'active' ||
      response?.dashboard_access?.allowed !== true
    ) {
      return {
        name: 'open-store',
        replace: true
      }
    }

    return true

  } catch (error) {

    return {
      name: 'open-store',
      replace: true
    }

  }

})

export default router