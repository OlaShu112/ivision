
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api/http'

import {
  Store,
  CreditCard,
  ChartNoAxesCombined,
  Package,
  Users,
  Sparkles,
  Globe,
  ShieldCheck,
  ArrowRight,
  CheckCircle,
  ShoppingBag,
  Settings,
  LayoutDashboard,
  Building2,
  CalendarCheck,
  GalleryHorizontal,
  LayoutTemplate
} from 'lucide-vue-next'

/*
|--------------------------------------------------------------------------
| Platform Features
|--------------------------------------------------------------------------
*/

const features = [
  {
    icon: Store,
    title: 'Your Own Business Website',
    description: 'Create an independent business website or online storefront that reflects your business and brand.'
  },
  {
    icon: CreditCard,
    title: 'Flexible Payments',
    description: 'Choose integrated payments or connect your own supported payment provider.'
  },
  {
    icon: Package,
    title: 'Product & Inventory Management',
    description: 'Organise your products, manage stock and maintain your online catalogue.'
  },
  {
    icon: Users,
    title: 'Customer Management',
    description: 'Manage customer relationships and build a better customer experience.'
  },
  {
    icon: ChartNoAxesCombined,
    title: 'Business Analytics',
    description: 'Understand your sales, orders and overall business performance.'
  },
  {
    icon: Sparkles,
    title: 'Intelligent Business Tools',
    description: 'Discover our planned AI-powered tools for smarter business operations.'
  },
  {
    icon: Globe,
    title: 'Independent Business Domains',
    description: 'Our roadmap includes custom domains and hosted business websites.'
  },
  {
    icon: ShieldCheck,
    title: 'Secure Business Management',
    description: 'Manage your business through an authenticated administration portal.'
  }
]

/*
|--------------------------------------------------------------------------
| Business Solutions
|--------------------------------------------------------------------------
*/

const solutions = [
  'Fashion & Clothing',
  'Beauty & Cosmetics',
  'Electronics & Technology',
  'Food & Grocery',
  'Home & Furniture',
  'Health & Wellness',
  'Jewellery & Accessories',
  'General Retail',
  'Professional Services',
  'Corporate Organisations',
  'Creative & Digital Agencies',
  'Consultancy & Advisory'
]

/*
|--------------------------------------------------------------------------
| Website Solutions
|--------------------------------------------------------------------------
*/

const websiteSolutions = [
  {
    key: 'ecommerce',
    icon: ShoppingBag,
    title: 'E-commerce',
    heading: 'E-commerce Websites',
    description:
      'Sell products, manage inventory, accept payments and grow your online business.',
    status: 'Existing foundation'
  },
  {
    key: 'corporate',
    icon: Building2,
    title: 'Corporate',
    heading: 'Corporate Websites',
    description:
      'Establish a professional online presence, showcase your organisation and generate business enquiries.',
    status: 'Coming soon'
  },
  {
    key: 'services',
    icon: CalendarCheck,
    title: 'Services',
    heading: 'Service Websites',
    description:
      'Showcase your professional services, manage appointments and connect with your customers.',
    status: 'Coming soon'
  },
  {
    key: 'portfolio',
    icon: GalleryHorizontal,
    title: 'Portfolio',
    heading: 'Portfolio Websites',
    description:
      'Showcase your creativity, professional projects, achievements and expertise.',
    status: 'Coming soon'
  }
]

/*
|--------------------------------------------------------------------------
| Website Solution Selection
|--------------------------------------------------------------------------
*/

const router = useRouter()

const selectedWebsiteType = ref('')

const selectedWebsiteSolution = computed(() =>
  websiteSolutions.find(
    solution => solution.key === selectedWebsiteType.value
  ) || null
)

function selectWebsiteSolution(solution) {
  const available = websiteSolutions.some(
    item => item.key === solution.key
  )

  if (!available) return

  selectedWebsiteType.value = solution.key

  router.push({
    name: 'platform-home',
    hash: '#pricing'
  })
}

/*
|--------------------------------------------------------------------------
| Website Functionality Comparison
|--------------------------------------------------------------------------
|
| Website design is independent of business functionality.
|
| These capabilities represent the planned platform functionality.
| Actual availability depends on implementation, subscription
| entitlements and enabled business modules.
|
*/

const websiteCapabilities = [
  {
    name: 'Website templates',
    ecommerce: true,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'Theme editor',
    ecommerce: true,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'Custom pages',
    ecommerce: true,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'Custom domains',
    ecommerce: true,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'SEO management',
    ecommerce: true,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'Newsletter',
    ecommerce: true,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'Product catalogue',
    ecommerce: true,
    corporate: false,
    services: false,
    portfolio: false
  },
  {
    name: 'Shopping cart',
    ecommerce: true,
    corporate: false,
    services: false,
    portfolio: false
  },
  {
    name: 'Online payments',
    ecommerce: true,
    corporate: false,
    services: false,
    portfolio: false
  },
  {
    name: 'Appointment bookings',
    ecommerce: false,
    corporate: false,
    services: true,
    portfolio: false
  },
  {
    name: 'Enquiry management',
    ecommerce: false,
    corporate: true,
    services: true,
    portfolio: true
  },
  {
    name: 'Portfolio gallery',
    ecommerce: false,
    corporate: false,
    services: false,
    portfolio: true
  },
  {
    name: 'AI assistant',
    ecommerce: false,
    corporate: false,
    services: false,
    portfolio: false
  }
]

/*
|--------------------------------------------------------------------------
| Website Template Collection
|--------------------------------------------------------------------------
|
| Illustrative website template concepts.
|
| The existing website design is preserved.
|
| Additional template designs will be implemented separately.
|
| Template pricing, availability, licensing and preview images
| will subsequently be retrieved from the IVISION backend and
| managed by authorised platform administrators.
|
| No template prices are hardcoded here.
|
*/

const templateConcepts = [
  {
    key: 'classic',
    image: '/images/templates/ivision-classic.png',
    name: 'IVISION Classic',
    category: 'Commerce & Business',
    description:
      'Our existing website design, providing a flexible foundation for online businesses.',
    headline: 'Discover something exceptional.',
    previewBrand: 'CLASSIC',
    previewButton: 'Explore Collection',
    status: 'Existing design'
  },
  {
    key: 'luxe',
    image: '/images/templates/ivision-luxe.png',
    name: 'IVISION Luxe',
    category: 'Luxury & Premium Brands',
    description:
      'An elegant editorial design for luxury products, premium brands and sophisticated businesses.',
    headline: 'Elegance in every detail.',
    previewBrand: 'LUXE',
    previewButton: 'Discover More',
    status: 'Coming soon'
  },
  {
    key: 'corporate',
    image: '/images/templates/ivision-corporate.png',
    name: 'IVISION Corporate',
    category: 'Companies & Organisations',
    description:
      'A professional design for organisations, consultancies and established businesses.',
    headline: 'Building a better tomorrow.',
    previewBrand: 'CORPORATE',
    previewButton: 'Our Services',
    status: 'Coming soon'
  },
  {
    key: 'services',
    image: '/images/templates/ivision-services.png',
    name: 'IVISION Services',
    category: 'Professional Services',
    description:
      'A welcoming design for service providers, professionals and appointment-based businesses.',
    headline: 'Expertise you can trust.',
    previewBrand: 'SERVICES',
    previewButton: 'Book Appointment',
    status: 'Coming soon'
  },
  {
    key: 'studio',
    image: '/images/templates/ivision-studio.png',
    name: 'IVISION Studio',
    category: 'Creative & Portfolio',
    description:
      'A contemporary design for photographers, designers, artists and creative professionals.',
    headline: 'Creativity without boundaries.',
    previewBrand: 'STUDIO',
    previewButton: 'View Our Work',
    status: 'Coming soon'
  },
  {
  key: 'portfolio',
  image: '/images/templates/ivision-portfolio.png',
  name: 'IVISION Portfolio',
  category: 'Personal Branding & Professional Portfolios',
  description:
    'A sophisticated website design for professionals, graduates, developers and individuals to   showcase their skills, experience, qualifications and achievements.',
  headline: 'Your experience. Your story.',
  previewBrand: 'PORTFOLIO',
  previewButton: 'View My Projects',
  status: 'Coming soon'
 }
]

/*
|--------------------------------------------------------------------------
| Subscription Plans
|--------------------------------------------------------------------------
*/

const plans = ref([])
const plansLoading = ref(true)
const plansError = ref('')

function formatPlanPrice(amount, currency = 'GBP') {
  if (amount === null || amount === undefined) {
    return 'Not available'
  }

  return new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: currency.toUpperCase()
  }).format(Number(amount) / 100)
}

async function loadSubscriptionPlans() {
  plansLoading.value = true
  plansError.value = ''

  try {
    const response = await api(
      '/platform/subscription-plans'
    )

    const data = response?.data ?? response

    if (!Array.isArray(data)) {
      throw new Error('Invalid subscription catalogue.')
    }

    plans.value = data.map(plan => ({
      ...plan,
      features: Array.isArray(plan.features)
        ? plan.features.filter(
            feature => typeof feature === 'string'
          )
        : []
    }))

  } catch (error) {
    plans.value = []
    plansError.value =
      'Subscription plans are temporarily unavailable.'

  } finally {
    plansLoading.value = false
  }
}

onMounted(loadSubscriptionPlans)

/*
|--------------------------------------------------------------------------
| Frequently Asked Questions
|--------------------------------------------------------------------------
*/

const faqs = [
  {
    question: 'What is IVISION?',
    answer: 'IVISION is an intelligent digital business platform designed to help businesses establish their online presence, manage operations and grow through digital technology. Our platform is expanding beyond e-commerce to support corporate, service and portfolio websites.'
  },
  {
    question: 'Can I use my own payment gateway?',
    answer: 'Businesses can select their preferred payment arrangement during onboarding. Payment activation depends on provider availability and verification.'
  },
  {
    question: 'Can I use my own domain name?',
    answer: 'Custom domain support is part of the IVISION development roadmap.'
  },
  {
    question: 'How do I register my business?',
    answer: 'Create a business account, complete your business application and submit it for approval.'
  },
  {
    question: 'Will other businesses see my private information?',
    answer: 'IVISION is being developed around tenant-specific access controls. Businesses are intended to manage only their authorised business records.'
  },
  {
    question: 'Do I need to sell products to use IVISION?',
    answer: 'IVISION is expanding to support businesses that do not sell products online, including corporate organisations, professional service providers and creative professionals. These additional website solutions are currently under development.'
  },
  {
    question: 'Can I choose my own website template?',
    answer: 'Our planned website template marketplace will allow businesses to select from free and premium designs, customise their website appearance and retain their own business identity. Template availability and pricing will be managed by IVISION.'
  },
  {
    question: 'Will changing my website template remove my business information?',
    answer: 'The planned template switching functionality is designed to preserve existing business information, products, customers and website content while allowing businesses to change their website appearance.'
  },
  {
    question: 'Can I customise my website?',
    answer: 'The IVISION website builder provides customisation options for website colours, typography, branding, navigation, homepage content and other supported website settings.'
  },
  {
    question: 'Can I combine different business functionalities?',
    answer: 'IVISION is designed to support flexible business modules. Businesses will be able to combine supported functionality such as e-commerce, appointment bookings, enquiry management and intelligent business tools as these features become available.'
  }
]

/*
|--------------------------------------------------------------------------
| Illustrative Dashboard Data
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| Public Website Template Catalogue
|--------------------------------------------------------------------------
*/

const publishedTemplates = ref([])
const templatesLoading = ref(true)
const templatesError = ref('')

const websiteTemplates = computed(() =>
  templateConcepts.map(concept => {

    const record = publishedTemplates.value.find(item =>
      item.name?.toLowerCase() === concept.name.toLowerCase()
    )

    if (!record) {
      return {
        ...concept,
        status: templatesLoading.value
          ? 'Checking availability'
          : templatesError.value
            ? 'Availability unverified'
            : concept.status,
        priceLabel: null
      }
    }

    return {
      ...concept,

      id: record.id,
      slug: record.slug,

      name: record.name || concept.name,

      category:
        record.category || concept.category,

      description:
        record.short_description || concept.description,

      image:
        record.preview_image || concept.image,

      status:
        record.is_available
          ? 'Catalogue published'
          : 'Coming soon',

      priceLabel: null
    }
  })
)

async function loadWebsiteTemplates() {
  templatesLoading.value = true
  templatesError.value = ''

  try {
    const response = await api(
      '/website-templates',
      {
        params: {
          per_page: 50
        }
      }
    )

    const data = response?.data ?? response

    if (!Array.isArray(data)) {
      throw new Error('Invalid website template catalogue.')
    }

    publishedTemplates.value = data

  } catch (error) {
    publishedTemplates.value = []

    templatesError.value =
      'Template availability is temporarily unavailable.'

  } finally {
    templatesLoading.value = false
  }
}

onMounted(loadWebsiteTemplates)

const bars = [22, 35, 28, 45, 38, 58, 49, 68, 56, 79, 67, 92]
</script>

<template>
  <div class="iv-home">

    <!--
    |--------------------------------------------------------------------------
    | Hero Section
    |--------------------------------------------------------------------------
    -->

    <section class="iv-hero">
      <div class="iv-container iv-hero-grid">

        <div class="iv-hero-copy">

          <span class="iv-eyebrow">
            INTELLIGENT DIGITAL TECHNOLOGY
          </span>

          <h1>
            Build your business.
            <span>Grow your way.</span>
          </h1>

          <p>
            Everything you need to launch, manage
            and grow your business from one
            powerful digital business platform.
          </p>

          <div class="iv-hero-actions">

            <RouterLink
              :to="{
                name: 'platform-home',
                hash: '#website-solutions'
              }"
              class="iv-primary"
            >
              Start Your Business
              <ArrowRight :size="19" />
            </RouterLink>

            <RouterLink
              to="/#pricing"
              class="iv-secondary"
            >
              Explore Plans
            </RouterLink>

          </div>

          <div class="iv-benefits">
            <span>
              <CheckCircle :size="16" />
              Your own brand
            </span>

            <span>
              <CheckCircle :size="16" />
              Flexible payments
            </span>

            <span>
              <CheckCircle :size="16" />
              Business management
            </span>
          </div>

        </div>

        <div class="iv-preview">

          <div class="iv-preview-top">
            <span>IVISION BUSINESS</span>
            <span>Dashboard preview</span>
          </div>

          <div class="iv-preview-body">

            <aside class="iv-preview-sidebar">
              <LayoutDashboard />
              <ShoppingBag />
              <Package />
              <Users />
              <CreditCard />
              <Settings />
            </aside>

            <div class="iv-preview-main">

              <h3>Business Overview</h3>
              <p>Illustrative business performance</p>

              <div class="iv-preview-metrics">
                <div>
                  <small>Revenue</small>
                  <strong>£24,850</strong>
                </div>
                <div>
                  <small>Orders</small>
                  <strong>1,284</strong>
                </div>
                <div>
                  <small>Customers</small>
                  <strong>892</strong>
                </div>
              </div>

              <div class="iv-preview-chart">
                <strong>Sales Performance</strong>

                <div class="iv-chart-bars">
                  <div
                    v-for="(bar, index) in bars"
                    :key="index"
                    :style="{ height: bar + '%' }"
                  />
                </div>
              </div>

              <div class="iv-preview-order">
                <span>Recent orders</span>
                <span>Example data</span>
              </div>

            </div>

          </div>

        </div>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | Platform Features
    |--------------------------------------------------------------------------
    -->

    <section id="features" class="iv-section">
      <div class="iv-container">

        <div class="iv-section-heading">
          <span class="iv-eyebrow">PLATFORM FEATURES</span>

          <h2>
            Everything your business needs
          </h2>

          <p>
            Intelligent digital tools designed to support
            businesses at every stage of growth.
          </p>
        </div>

        <div class="iv-feature-grid">

          <article
            v-for="feature in features"
            :key="feature.title"
            class="iv-feature-card"
          >
            <div class="iv-feature-icon">
              <component :is="feature.icon" :size="26" />
            </div>

            <h3>{{ feature.title }}</h3>
            <p>{{ feature.description }}</p>
          </article>

        </div>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | Business Solutions
    |--------------------------------------------------------------------------
    -->

    <section id="solutions" class="iv-section iv-soft">
      <div class="iv-container">

        <div class="iv-section-heading">
          <span class="iv-eyebrow">BUSINESS SOLUTIONS</span>

          <h2>One platform. Many possibilities.</h2>

          <p>
            Designed for businesses across
            different industries and professions.
          </p>
        </div>

        <div class="iv-solution-grid">

          <div
            v-for="solution in solutions"
            :key="solution"
            class="iv-solution-card"
          >
            <Store :size="24" />
            <h3>{{ solution }}</h3>
          </div>

        </div>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | Website Solutions
    |--------------------------------------------------------------------------
    -->

    <section
      id="website-solutions"
      class="iv-section"
    >
      <div class="iv-container">

        <div class="iv-section-heading">

          <span class="iv-eyebrow">
            FLEXIBLE WEBSITE SOLUTIONS
          </span>

          <h2>
            Your business. Your website. Your possibilities.
          </h2>

          <p>
            Whether you sell products, provide professional
            services, manage an organisation or showcase
            your creative work, IVISION is designed to
            adapt to your business.
          </p>

        </div>

        <div class="iv-website-grid">

          <article
            v-for="solution in websiteSolutions"
            :key="solution.key"
            class="iv-website-card"
            :class="{
              'iv-website-selected':
                selectedWebsiteType === solution.key
            }"
          >

            <div class="iv-feature-icon">
              <component
                :is="solution.icon"
                :size="26"
              />
            </div>

            <h3>{{ solution.heading }}</h3>

            <p>{{ solution.description }}</p>

            <span class="iv-website-status">
              {{ solution.status }}
            </span>

            <button
              type="button"
              class="iv-solution-button"
              :aria-pressed="selectedWebsiteType === solution.key"
              @click="selectWebsiteSolution(solution)"
            >
              {{
                selectedWebsiteType === solution.key
                  ? 'Selected Solution'
                  : 'Explore Plans'
              }}

              <ArrowRight :size="17" />
            </button>

          </article>

        </div>

        <!--
        |--------------------------------------------------------------------------
        | Website Functionality Comparison
        |--------------------------------------------------------------------------
        -->

        <div class="iv-capability-section">

          <div class="iv-section-heading">

            <span class="iv-eyebrow">
              BUSINESS CAPABILITIES
            </span>

            <h2>
              One platform. Built around your needs.
            </h2>

            <p>
              Choose your website design independently
              of your business functionality.
              Explore the capabilities planned for
              each type of business website.
            </p>

          </div>

          <div
            class="iv-comparison-wrapper"
            role="region"
            aria-label="Website functionality comparison"
            tabindex="0"
          >

            <table class="iv-comparison-table">

              <caption class="iv-sr-only">
                Planned website functionality by business type
              </caption>

              <thead>

                <tr>

                  <th scope="col">
                    Functionality
                  </th>

                  <th
                    v-for="solution in websiteSolutions"
                    :key="solution.key"
                    scope="col"
                  >

                    <div class="iv-comparison-heading">

                      <component
                        :is="solution.icon"
                        :size="21"
                        aria-hidden="true"
                      />

                      <span>
                        {{ solution.title }}
                      </span>

                    </div>

                  </th>

                </tr>

              </thead>

              <tbody>

                <tr
                  v-for="capability in websiteCapabilities"
                  :key="capability.name"
                >

                  <th scope="row">
                    {{ capability.name }}
                  </th>

                  <td
                    v-for="solution in websiteSolutions"
                    :key="solution.key"
                  >

                    <span
                      v-if="capability[solution.key]"
                      class="iv-capability-included"
                    >

                      <CheckCircle
                        :size="20"
                        aria-hidden="true"
                      />

                      <span class="iv-sr-only">
                        Planned core functionality
                      </span>

                    </span>

                    <span
                      v-else
                      class="iv-capability-optional"
                    >
                      Optional
                    </span>

                  </td>

                </tr>

              </tbody>

            </table>

          </div>

          <div class="iv-comparison-legend">

            <span>
              <CheckCircle :size="17" />
              Planned core functionality
            </span>

            <span>
              Optional — additional business functionality
            </span>

          </div>

          <p class="iv-capability-note">
            This comparison represents the IVISION
            development roadmap. Feature availability
            will depend on implementation, subscription
            plans and enabled business modules.
          </p>

          <div class="iv-website-actions">

            <RouterLink
              to="/business/register"
              class="iv-primary"
            >
              Start Your Business
              <ArrowRight :size="19" />
            </RouterLink>

            <RouterLink
              to="/#templates"
              class="iv-secondary"
            >
              Explore Website Designs
            </RouterLink>

          </div>

        </div>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | Website Template Collection
    |--------------------------------------------------------------------------
    -->

    <section
      id="templates"
      class="iv-section iv-soft"
    >

      <div class="iv-container">

        <div class="iv-section-heading">

          <span class="iv-eyebrow">
            WEBSITE TEMPLATE COLLECTION
          </span>

          <h2>
            Start with a design. Make it your own.
          </h2>

          <p>
            Discover our planned collection of professionally
            designed website templates, created to reflect
            your business, your brand and your ambitions.
          </p>

        </div>

        <p v-if="templatesError" role="alert">
          {{ templatesError }}

          <button
            type="button"
            class="iv-secondary"
            @click="loadWebsiteTemplates"
          >
            Retry
          </button>
        </p>

        <div class="iv-template-grid">

          <article
            v-for="template in websiteTemplates"
            :key="template.key"
            class="iv-template-card"
          >

            <!-- Professional website template image -->

            <img
              :src="template.image"
              :alt="`${template.name} website design concept`"
              class="iv-template-image"
              loading="lazy"
              decoding="async"
              @error="$event.target.hidden = true"
            />

            <!-- Existing illustrative fallback preview -->

            <div
              class="iv-template-preview"
              :class="'iv-template-preview--' + template.key"
              aria-hidden="true"
            >

              <div class="iv-template-browser">

                <span></span>
                <span></span>
                <span></span>

                <div class="iv-template-address">
                  yourbusiness.com
                </div>

              </div>

              <div class="iv-template-mini-header">

                <strong>
                  {{ template.previewBrand }}
                </strong>

                <div class="iv-template-mini-nav">
                  <span>Home</span>
                  <span>About</span>
                  <span>Contact</span>
                </div>

              </div>

              <div class="iv-template-mini-hero">

                <div class="iv-template-mini-copy">

                  <small>
                    YOUR BUSINESS. YOUR BRAND.
                  </small>

                  <strong>
                    {{ template.headline }}
                  </strong>

                  <span class="iv-template-mini-button">
                    {{ template.previewButton }}
                  </span>

                </div>

                <div class="iv-template-mini-art">

                  <div class="iv-template-art-shape"></div>

                </div>

              </div>

              <div class="iv-template-mini-content">

                <div></div>
                <div></div>
                <div></div>

              </div>

            </div>

            <div class="iv-template-information">

              <span class="iv-template-category">
                {{ template.category }}
              </span>

              <h3>{{ template.name }}</h3>

              <p>{{ template.description }}</p>

              <div class="iv-template-bottom">

                <span class="iv-website-status">
                  {{ template.status }}
                </span>

                <span class="iv-template-concept-label">
                  <LayoutTemplate :size="14" />
                  {{ template.id
                    ? 'IVISION Template'
                    : 'Design concept' }}
                </span>

              </div>

            </div>

          </article>

        </div>

        <div class="iv-template-message">

          <div class="iv-feature-icon">
            <Sparkles :size="26" />
          </div>

          <div>

            <h3>
              Your website. Your identity.
            </h3>

            <p>
              Our website builder is designed to give
              businesses control over their colours,
              typography, branding, navigation, content
              and website appearance.
            </p>

            <p>
              Free and premium template availability
              and pricing will be confirmed before
              the template marketplace launches.
            </p>

          </div>

        </div>

        <div class="iv-website-actions">

          <RouterLink
            to="/business/register"
            class="iv-primary"
          >
            Register Your Interest
            <ArrowRight :size="19" />
          </RouterLink>

          <RouterLink
            to="/#pricing"
            class="iv-secondary"
          >
            Explore Subscription Plans
          </RouterLink>

        </div>

      </div>

    </section>

    <!--
    |--------------------------------------------------------------------------
    | Subscription Plans
    |--------------------------------------------------------------------------
    -->

    <section id="pricing" class="iv-section">
      <div class="iv-container">

        <div class="iv-section-heading">

          <span class="iv-eyebrow">SUBSCRIPTION PLANS</span>

          <h2>Choose the right plan for your business</h2>

          <p>
            Explore subscription plans configured for your business.
            Paid subscription activation is subject to availability.
          </p>

        </div>

        <div
          v-if="selectedWebsiteSolution"
          class="iv-selected-package"
        >
          <div>
            <small>Your selected website solution</small>

            <strong>
              {{ selectedWebsiteSolution.heading }}
            </strong>
          </div>

          <RouterLink
            :to="{
              name: 'platform-home',
              hash: '#website-solutions'
            }"
            class="iv-change-solution"
          >
            Change Website Solution
          </RouterLink>
        </div>

        <p v-if="plansLoading" role="status">
          Loading subscription plans...
        </p>

        <p v-else-if="plansError" role="alert">
          {{ plansError }}
          <button
            type="button"
            class="iv-secondary"
            @click="loadSubscriptionPlans"
          >
            Retry
          </button>
        </p>

        <p v-else-if="!plans.length">
          Subscription plans will be available soon.
        </p>

        <div v-else class="iv-pricing-grid">

          <article
            v-for="plan in plans"
            :key="plan.name"
            class="iv-plan"
          >

            <h3>{{ plan.name }}</h3>

            <p>{{ plan.description }}</p>

            <div class="iv-plan-price">
              {{
                formatPlanPrice(
                  plan.monthly_price_minor,
                  plan.currency
                )
              }}
              <small v-if="plan.monthly_price_minor != null">
                / month
              </small>
            </div>

            <p v-if="plan.annual_price_minor != null">
              {{
                formatPlanPrice(
                  plan.annual_price_minor,
                  plan.currency
                )
              }} / year
            </p>

            <ul>
              <li
                v-for="feature in plan.features"
                :key="feature"
              >
                <CheckCircle :size="17" />
                {{ feature }}
              </li>
            </ul>

            <RouterLink
              to="/business/register"
              class="iv-secondary"
            >
              Register Your Interest
            </RouterLink>

          </article>

        </div>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | About IVISION
    |--------------------------------------------------------------------------
    -->

    <section id="about" class="iv-section iv-soft">
      <div class="iv-container iv-about">

        <span class="iv-eyebrow">ABOUT IVISION</span>

        <h2>
          Technology built around your business
        </h2>

        <p>
          IVISION is designed to simplify digital
          business operations by bringing online storefronts,
          business websites, business management,
          customer engagement and payment technology together.
        </p>

        <p>
          Our objective is to give businesses the
          flexibility to operate independently,
          maintain their own identity and grow
          through intelligent technology.
        </p>

        <p>
          Our vision extends beyond e-commerce.
          We are developing a flexible digital ecosystem
          that supports businesses across industries,
          professions and different stages of growth.
        </p>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | Frequently Asked Questions
    |--------------------------------------------------------------------------
    -->

    <section id="faq" class="iv-section">
      <div class="iv-container">

        <div class="iv-section-heading">
          <h2>Frequently Asked Questions</h2>
        </div>

        <div class="iv-faq">

          <details
            v-for="faq in faqs"
            :key="faq.question"
          >
            <summary>{{ faq.question }}</summary>
            <p>{{ faq.answer }}</p>
          </details>

        </div>

      </div>
    </section>

    <!--
    |--------------------------------------------------------------------------
    | Final Call to Action
    |--------------------------------------------------------------------------
    -->

    <section class="iv-final-cta">
      <div class="iv-container">

        <h2>Your next business starts here.</h2>

        <p>
          Create your IVISION business account today.
        </p>

        <RouterLink
          to="/business/register"
          class="iv-white-button"
        >
          Get Started with IVISION
          <ArrowRight :size="19" />
        </RouterLink>

      </div>
    </section>

  </div>
</template>

<style scoped>

/*
|--------------------------------------------------------------------------
| Existing Platform Styles
|--------------------------------------------------------------------------
*/

.iv-home {
  color: #142033;
}

.iv-home * {
  box-sizing: border-box;
}

.iv-container {
  width: min(1280px, calc(100% - 64px));
  margin: auto;
}

.iv-hero {
  background: linear-gradient(135deg, #f5f8ff, #fff);
  padding: 110px 0;
}

.iv-hero-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 65px;
  align-items: center;
}

.iv-eyebrow {
  color: #315fc5;
  font-size: 12px;
  letter-spacing: 2px;
  font-weight: 700;
}

.iv-hero h1 {
  font-family: inherit;
  font-size: clamp(40px, 5vw, 68px);
  line-height: 1.12;
  letter-spacing: -2px;
  font-weight: 800;
  margin: 24px 0;
}

.iv-hero h1 span {
  display: block;
  color: #315fc5;
}

.iv-hero-copy > p {
  font-size: 18px;
  color: #667085;
  line-height: 1.8;
}

.iv-hero-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 14px;
  margin: 32px 0;
}

.iv-primary,
.iv-secondary,
.iv-white-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 15px 23px;
  border-radius: 7px;
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
}

.iv-primary {
  background: #142033;
  color: white;
}

.iv-secondary {
  background: #fff;
  color: #142033;
  border: 1px solid #d0d5dd;
}

.iv-white-button {
  background: #fff;
  color: #142033;
}

.iv-benefits {
  display: flex;
  flex-wrap: wrap;
  gap: 15px;
}

.iv-benefits span {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  color: #667085;
}

.iv-benefits svg {
  color: #315fc5;
}

.iv-preview {
  border: 1px solid #dce2ec;
  border-radius: 14px;
  background: #fff;
  box-shadow: 0 20px 65px rgba(20, 32, 51, .12);
  overflow: hidden;
}

.iv-preview-top {
  padding: 17px;
  background: #142033;
  color: white;
  display: flex;
  justify-content: space-between;
  gap: 12px;
  font-size: 11px;
}

.iv-preview-body {
  display: flex;
  min-height: 340px;
}

.iv-preview-sidebar {
  background: #f2f4f7;
  width: 55px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 25px;
  padding: 25px 10px;
  color: #667085;
}

.iv-preview-sidebar svg {
  width: 19px;
}

.iv-preview-main {
  flex: 1;
  min-width: 0;
  padding: 20px;
}

.iv-preview-main h3 {
  font-size: 18px;
  margin: 0;
}

.iv-preview-main > p {
  font-size: 11px;
  color: #667085;
}

.iv-preview-metrics {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  margin: 20px 0;
}

.iv-preview-metrics > div {
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  padding: 12px 8px;
}

.iv-preview-metrics small {
  display: block;
  color: #667085;
  font-size: 10px;
}

.iv-preview-metrics strong {
  display: block;
  font-size: clamp(12px, 1.5vw, 21px);
  margin-top: 7px;
}

.iv-preview-chart {
  border: 1px solid #e5e7eb;
  border-radius: 7px;
  padding: 16px;
  font-size: 12px;
}

.iv-chart-bars {
  height: 140px;
  display: flex;
  align-items: flex-end;
  gap: 7px;
  padding-top: 20px;
}

.iv-chart-bars > div {
  flex: 1;
  background: #5276cb;
  border-radius: 3px 3px 0 0;
}

.iv-preview-order {
  display: flex;
  justify-content: space-between;
  margin-top: 20px;
  color: #667085;
  font-size: 11px;
}

.iv-section {
  padding: 90px 0;
  scroll-margin-top: 95px;
}

.iv-soft {
  background: #f6f8fc;
}

.iv-section-heading {
  max-width: 750px;
  text-align: center;
  margin: 0 auto 45px;
}

.iv-section h2,
.iv-final-cta h2 {
  font-family: inherit;
  font-size: clamp(28px, 3.5vw, 42px);
  font-weight: 750;
  letter-spacing: -1px;
  line-height: 1.25;
}

.iv-section-heading p,
.iv-about p {
  color: #667085;
  line-height: 1.8;
  font-size: 16px;
}

.iv-feature-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 22px;
}

.iv-feature-card,
.iv-plan,
.iv-solution-card {
  border: 1px solid #e4e7ec;
  border-radius: 12px;
  background: #fff;
  padding: 28px;
}

.iv-feature-icon {
  width: 50px;
  height: 50px;
  background: #edf2ff;
  color: #315fc5;
  display: grid;
  place-items: center;
  border-radius: 10px;
}

.iv-feature-card h3 {
  font-size: 17px;
  margin-top: 22px;
}

.iv-feature-card p,
.iv-plan p {
  color: #667085;
  font-size: 14px;
  line-height: 1.8;
}

.iv-solution-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
}

.iv-solution-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  gap: 12px;
}

.iv-solution-card h3 {
  font-size: 15px;
  margin: 0;
}

.iv-pricing-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 25px;
}

.iv-plan {
  display: flex;
  flex-direction: column;
}

.iv-plan h3 {
  font-size: 24px;
  margin: 0;
}

.iv-plan-price {
  font-size: 28px;
  font-weight: 700;
  padding: 25px 0;
}

.iv-plan ul {
  list-style: none;
  padding: 0;
  margin: 0 0 30px;
  flex: 1;
}

.iv-plan li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 0;
  font-size: 14px;
}

.iv-plan li svg {
  color: #315fc5;
  flex-shrink: 0;
}

.iv-about {
  text-align: center;
  max-width: 850px;
}

.iv-faq {
  max-width: 850px;
  margin: auto;
}

.iv-faq details {
  border-bottom: 1px solid #e4e7ec;
  padding: 22px 0;
}

.iv-faq summary {
  font-weight: 600;
  cursor: pointer;
}

.iv-faq p {
  line-height: 1.8;
  color: #667085;
}

.iv-final-cta {
  background: #142033;
  color: white;
  text-align: center;
  padding: 80px 0;
}

.iv-final-cta h2 {
  color: white;
}

.iv-final-cta p {
  color: #d0d5dd;
  margin-bottom: 30px;
}

/*
|--------------------------------------------------------------------------
| Existing Responsive Styles
|--------------------------------------------------------------------------
*/

@media (max-width: 1000px) {
  .iv-hero-grid {
    grid-template-columns: 1fr;
  }

  .iv-feature-grid,
  .iv-solution-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .iv-hero {
    padding: 70px 0;
  }
}

@media (max-width: 600px) {
  .iv-container {
    width: calc(100% - 36px);
  }

  .iv-feature-grid,
  .iv-solution-grid,
  .iv-pricing-grid {
    grid-template-columns: 1fr;
  }

  .iv-section {
    padding: 55px 0;
  }

  .iv-hero h1 {
    font-size: 40px;
  }

  .iv-preview-sidebar {
    display: none;
  }
}

/*
|--------------------------------------------------------------------------
| Website Solutions
|--------------------------------------------------------------------------
*/

.iv-website-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 22px;
}

.iv-website-card {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  border: 1px solid #e4e7ec;
  border-radius: 12px;
  background: #fff;
  padding: 28px;
  transition:
    transform .2s ease,
    box-shadow .2s ease;
}

.iv-website-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 12px 35px rgba(20, 32, 51, .08);
}

.iv-website-card h3 {
  font-size: 19px;
  margin: 22px 0 10px;
}

.iv-website-card p {
  font-size: 14px;
  line-height: 1.8;
  color: #667085;
  margin: 0 0 22px;
  flex: 1;
}

.iv-website-status {
  display: inline-flex;
  align-items: center;
  padding: 7px 11px;
  border-radius: 5px;
  background: #f2f4f7;
  color: #475467;
  font-size: 11px;
  font-weight: 600;
}

/*
|--------------------------------------------------------------------------
| Website Capability Comparison
|--------------------------------------------------------------------------
*/

.iv-capability-section {
  margin-top: 85px;
}

.iv-comparison-wrapper {
  overflow-x: auto;
  border: 1px solid #e4e7ec;
  border-radius: 12px;
  background: #fff;
}

.iv-comparison-wrapper:focus-visible {
  outline: 3px solid #315fc5;
  outline-offset: 4px;
}

.iv-comparison-table {
  width: 100%;
  min-width: 720px;
  border-collapse: collapse;
  table-layout: fixed;
}

.iv-comparison-table thead {
  background: #142033;
  color: #fff;
}

.iv-comparison-table th,
.iv-comparison-table td {
  padding: 20px 16px;
  text-align: center;
  font-size: 14px;
  border-bottom: 1px solid #e4e7ec;
}

.iv-comparison-table thead th {
  font-weight: 600;
  padding: 25px 16px;
  border-bottom: 0;
}

.iv-comparison-table th:first-child {
  width: 28%;
  text-align: left;
  padding-left: 25px;
}

.iv-comparison-heading {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.iv-comparison-table tbody th {
  color: #142033;
  font-weight: 600;
}

.iv-comparison-table tbody tr:nth-child(even) {
  background: #f8fafc;
}

.iv-comparison-table tbody tr:hover {
  background: #edf2ff;
}

.iv-comparison-table tbody tr:last-child th,
.iv-comparison-table tbody tr:last-child td {
  border-bottom: 0;
}

.iv-capability-included {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  color: #16803d;
}

.iv-capability-optional {
  font-size: 12px;
  font-weight: 500;
  color: #667085;
}

.iv-comparison-legend {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 24px;
  margin-top: 25px;
}

.iv-comparison-legend span {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-size: 13px;
  color: #667085;
}

.iv-comparison-legend svg {
  color: #16803d;
}

.iv-capability-note {
  max-width: 850px;
  margin: 20px auto 0;
  text-align: center;
  color: #667085;
  font-size: 13px;
  line-height: 1.8;
}

.iv-website-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  align-items: center;
  gap: 14px;
  margin-top: 35px;
}

.iv-sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/*
|--------------------------------------------------------------------------
| Website Template Collection
|--------------------------------------------------------------------------
*/

.iv-template-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 25px;
}

.iv-template-card {
  min-width: 0;
  background: #fff;
  border: 1px solid #e4e7ec;
  border-radius: 12px;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  transition:
    transform .2s ease,
    box-shadow .2s ease;
}

.iv-template-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 15px 40px rgba(20, 32, 51, .10);
}

/*
|--------------------------------------------------------------------------
| Illustrative Template Previews
|--------------------------------------------------------------------------
*/

.iv-template-preview {
  --template-background: #f4f6f9;
  --template-text: #142033;
  --template-accent: #315fc5;
  --template-art: #dce6f5;

  min-height: 235px;
  background: var(--template-background);
  color: var(--template-text);
  border-bottom: 1px solid #e4e7ec;
}

.iv-template-preview--classic {
  --template-background: #f7f8fa;
  --template-text: #142033;
  --template-accent: #315fc5;
  --template-art: #dce6f5;
}

.iv-template-preview--luxe {
  --template-background: #201d1a;
  --template-text: #f7ebd7;
  --template-accent: #c7a46c;
  --template-art: #62503b;
}

.iv-template-preview--corporate {
  --template-background: #eaf0f8;
  --template-text: #18365d;
  --template-accent: #245ba0;
  --template-art: #a9bfdc;
}

.iv-template-preview--services {
  --template-background: #edf5ef;
  --template-text: #234638;
  --template-accent: #39785b;
  --template-art: #b8d9c5;
}

.iv-template-preview--studio {
  --template-background: #f5ede5;
  --template-text: #352b25;
  --template-accent: #995c40;
  --template-art: #d9bba7;
}

.iv-template-browser {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 10px 12px;
  background: #e9edf2;
}

.iv-template-browser > span {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: #98a2b3;
}

.iv-template-address {
  flex: 1;
  margin-left: 8px;
  padding: 5px;
  border-radius: 4px;
  background: #fff;
  color: #667085;
  text-align: center;
  font-size: 8px;
}

.iv-template-mini-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 15px;
}

.iv-template-mini-header strong {
  font-size: 10px;
  letter-spacing: 2px;
}

.iv-template-mini-nav {
  display: flex;
  gap: 8px;
  font-size: 7px;
}

.iv-template-mini-hero {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 10px;
  align-items: center;
  padding: 12px 15px;
}

.iv-template-mini-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
}

.iv-template-mini-copy small {
  font-size: 6px;
  font-weight: 600;
  letter-spacing: 1px;
}

.iv-template-mini-copy strong {
  font-size: clamp(15px, 1.7vw, 23px);
  line-height: 1.15;
  letter-spacing: -.5px;
}

.iv-template-mini-button {
  display: inline-block;
  background: var(--template-accent);
  color: #fff;
  border-radius: 3px;
  font-size: 7px;
  padding: 7px 10px;
}

.iv-template-preview--luxe .iv-template-mini-button {
  color: #201d1a;
}

.iv-template-mini-art {
  min-height: 110px;
  display: grid;
  place-items: center;
  border-radius: 5px;
  background: var(--template-art);
  overflow: hidden;
}

.iv-template-art-shape {
  width: 60%;
  aspect-ratio: 3 / 4;
  border-radius: 50% 50% 10px 10px;
  background: var(--template-accent);
  opacity: .75;
}

.iv-template-preview--corporate .iv-template-art-shape {
  border-radius: 5px;
  transform: rotate(-12deg);
}

.iv-template-preview--services .iv-template-art-shape {
  border-radius: 50%;
  aspect-ratio: 1;
}

.iv-template-preview--studio .iv-template-art-shape {
  border-radius: 4px 45% 4px 45%;
  transform: rotate(15deg);
}

.iv-template-preview--luxe .iv-template-mini-copy strong,
.iv-template-preview--studio .iv-template-mini-copy strong {
  font-family: Georgia, serif;
}

.iv-template-mini-content {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  padding: 8px 15px 15px;
}

.iv-template-mini-content > div {
  height: 24px;
  border-radius: 3px;
  background: var(--template-art);
}

/*
|--------------------------------------------------------------------------
| Template Information
|--------------------------------------------------------------------------
*/

.iv-template-information {
  padding: 25px;
  display: flex;
  flex-direction: column;
  flex: 1;
}

.iv-template-category {
  color: #315fc5;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: .5px;
}

.iv-template-information h3 {
  margin: 10px 0;
  font-size: 21px;
}

.iv-template-information p {
  color: #667085;
  font-size: 14px;
  line-height: 1.8;
  min-height: 76px;
  flex: 1;
}

.iv-template-bottom {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 18px;
  border-top: 1px solid #e4e7ec;
  margin-top: auto;
}

.iv-template-concept-label {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 11px;
  color: #667085;
}

.iv-template-message {
  display: flex;
  align-items: flex-start;
  gap: 22px;
  margin-top: 40px;
  padding: 30px;
  border: 1px solid #dce2ec;
  border-radius: 12px;
  background: #fff;
}

.iv-template-message .iv-feature-icon {
  flex-shrink: 0;
}

.iv-template-message h3 {
  margin: 0 0 10px;
  font-size: 20px;
}

.iv-template-message p {
  margin: 8px 0 0;
  color: #667085;
  font-size: 14px;
  line-height: 1.8;
}

/*
|--------------------------------------------------------------------------
| Additional Accessibility Styles
|--------------------------------------------------------------------------
*/

.iv-primary:focus-visible,
.iv-secondary:focus-visible,
.iv-white-button:focus-visible,
.iv-faq summary:focus-visible {
  outline: 3px solid #315fc5;
  outline-offset: 4px;
}

/*
|--------------------------------------------------------------------------
| Responsive Website Solutions
|--------------------------------------------------------------------------
*/

@media (max-width: 1000px) {
  .iv-website-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .iv-template-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .iv-capability-section {
    margin-top: 65px;
  }
}

@media (max-width: 600px) {
  .iv-website-grid,
  .iv-template-grid {
    grid-template-columns: 1fr;
  }

  .iv-website-card {
    padding: 24px;
  }

  .iv-capability-section {
    margin-top: 50px;
  }

  .iv-comparison-table th,
  .iv-comparison-table td {
    padding: 16px 12px;
  }

  .iv-comparison-legend {
    align-items: flex-start;
    flex-direction: column;
    gap: 12px;
  }

  .iv-website-actions {
    flex-direction: column;
    align-items: stretch;
  }

  .iv-template-message {
    flex-direction: column;
    padding: 24px;
  }

  .iv-template-mini-copy strong {
    font-size: 22px;
  }

  .iv-template-information p {
    min-height: auto;
  }
}

@media (prefers-reduced-motion: reduce) {
  .iv-website-card,
  .iv-template-card {
    transition: none;
  }

  .iv-website-card:hover,
  .iv-template-card:hover {
    transform: none;
  }
}


/*
|--------------------------------------------------------------------------
| Professional Website Template Images
|--------------------------------------------------------------------------
*/

.iv-template-image {
  display: block;
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: contain;
  object-position: center;
  background: #f4f6f9;
  border-bottom: 1px solid #e4e7ec;
}

.iv-template-image[hidden] {
  display: none;
}

.iv-template-image:not([hidden]) + .iv-template-preview {
  display: none;
}

@media (max-width: 600px) {
  .iv-template-image {
    aspect-ratio: 4 / 3;
  }
}

/*
|--------------------------------------------------------------------------
| Website Solution Selection
|--------------------------------------------------------------------------
*/

.iv-website-card {
  transition:
    border-color 0.2s ease,
    box-shadow 0.2s ease,
    transform 0.2s ease;
}

.iv-website-card:hover {
  transform: translateY(-3px);
  border-color: #94a3b8;
}

.iv-website-selected {
  border-color: #0f172a !important;
  box-shadow: 0 0 0 1px #0f172a;
}

.iv-solution-button {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
  margin-top: 20px;
  padding: 13px 16px;
  border: 1px solid #0f172a;
  border-radius: 8px;
  background: #0f172a;
  color: #ffffff;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s ease;
}

.iv-solution-button:hover {
  background: #334155;
}

.iv-solution-button:focus-visible {
  outline: 3px solid #94a3b8;
  outline-offset: 3px;
}

.iv-website-selected .iv-solution-button {
  background: #ffffff;
  color: #0f172a;
}

.iv-selected-package {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
  padding: 20px 24px;
  margin-bottom: 32px;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}

.iv-selected-package strong {
  display: block;
  margin-top: 5px;
  color: #0f172a;
  font-size: 18px;
}

.iv-selected-package small {
  color: #64748b;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 1px;
  text-transform: uppercase;
}

.iv-change-solution {
  border: 0;
  background: transparent;
  color: #0f172a;
  font: inherit;
  font-size: 14px;
  font-weight: 600;
  text-decoration: underline;
  cursor: pointer;
}

@media (max-width: 640px) {
  .iv-selected-package {
    align-items: flex-start;
    flex-direction: column;
  }
}

@media (prefers-reduced-motion: reduce) {
  .iv-website-card,
  .iv-solution-button {
    transition: none;
  }

  .iv-website-card:hover {
    transform: none;
  }
}

</style>
