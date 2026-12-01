import {
  createRouter,
  createWebHistory,
} from 'vue-router'

import { useAuthStore } from '@/stores/auth'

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
      |
      | Additional employee, department, permission,
      | invitation and security management routes
      | will be registered as their pages are implemented.
      |
      */

      {
        path: 'access',

        component: () =>
          import('../layouts/AccessManagementLayout.vue'),

        children: [

          /*
          |--------------------------------------------------------------------------
          | Access Management Default Route
          |--------------------------------------------------------------------------
          */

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

router.beforeEach((to) => {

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

  if (to.meta.admin && !auth.isAdmin) {

    return {

      name: 'account',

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

    if (to.name === 'admin-login') {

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

export default router