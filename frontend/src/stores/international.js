import { defineStore } from 'pinia'

import {
  internationalOverviewApi,
  internationalCurrencyApi,
  internationalCountryApi,
  internationalExchangeRateApi,
  internationalSettingsApi,
  internationalAuditApi,
} from '../api/international'

export const useInternationalStore = defineStore(
  'international',
  {
    state: () => ({
      overview: null,

      currencies: [],
      countries: [],
      exchangeRates: [],
      auditLogs: [],

      settings: null,
      settingsMeta: null,

      pagination: {
        currencies: null,
        countries: null,
        exchangeRates: null,
        auditLogs: null,
      },

      loading: {
        overview: false,
        currencies: false,
        countries: false,
        exchangeRates: false,
        settings: false,
        auditLogs: false,
      },

      errors: {
        overview: null,
        currencies: null,
        countries: null,
        exchangeRates: null,
        settings: null,
        auditLogs: null,
      },

      saving: false,
    }),

    getters: {
      totalCurrencies: (state) =>
        state.overview?.currencies?.total ?? null,

      activeCurrencies: (state) =>
        state.overview?.currencies?.active ?? null,

      totalCountries: (state) =>
        state.overview?.countries?.total ?? null,

      paymentCountries: (state) =>
        state.overview?.countries?.payment_enabled ?? null,

      totalExchangeRates: (state) =>
        state.overview?.exchange_rates?.total ?? null,

      defaultCurrency: (state) =>
        state.overview?.settings?.default_currency ?? null,

      reportingCurrency: (state) =>
        state.overview?.settings?.reporting_currency ?? null,

      canManageSettings: (state) =>
        state.settingsMeta?.settings_editable === true,
    },

    actions: {
      /*
      |--------------------------------------------------------------------------
      | International Overview
      |--------------------------------------------------------------------------
      */

      async loadOverview() {
        this.loading.overview = true
        this.errors.overview = null

        try {
          const response =
            await internationalOverviewApi.overview()

          this.overview = response.data

          return this.overview
        } catch (error) {
          this.overview = null

          this.errors.overview =
            error.message || 'Unable to load overview.'

          throw error
        } finally {
          this.loading.overview = false
        }
      },

      /*
      |--------------------------------------------------------------------------
      | Currency Management
      |--------------------------------------------------------------------------
      */

      async loadCurrencies(params = {}) {
        this.loading.currencies = true
        this.errors.currencies = null

        try {
          const response =
            await internationalCurrencyApi.index(params)

          this.currencies = response.data ?? []

          this.pagination.currencies =
            response.meta ?? null

          return response
        } catch (error) {
          this.currencies = []
          this.pagination.currencies = null

          this.errors.currencies =
            error.message || 'Unable to load currencies.'

          throw error
        } finally {
          this.loading.currencies = false
        }
      },

      async updateCurrency(id, data) {
        this.saving = true

        try {
          return await internationalCurrencyApi.update(
            id,
            data
          )
        } finally {
          this.saving = false
        }
      },

      /*
      |--------------------------------------------------------------------------
      | Country Management
      |--------------------------------------------------------------------------
      */

      async loadCountries(params = {}) {
        this.loading.countries = true
        this.errors.countries = null

        try {
          const response =
            await internationalCountryApi.index(params)

          this.countries = response.data ?? []

          this.pagination.countries =
            response.meta ?? null

          return response
        } catch (error) {
          this.countries = []
          this.pagination.countries = null

          this.errors.countries =
            error.message || 'Unable to load countries.'

          throw error
        } finally {
          this.loading.countries = false
        }
      },

      async updateCountry(id, data) {
        this.saving = true

        try {
          return await internationalCountryApi.update(
            id,
            data
          )
        } finally {
          this.saving = false
        }
      },

      /*
      |--------------------------------------------------------------------------
      | Exchange Rate Management
      |--------------------------------------------------------------------------
      */

      async loadExchangeRates(params = {}) {
        this.loading.exchangeRates = true
        this.errors.exchangeRates = null

        try {
          const response =
            await internationalExchangeRateApi.index(params)

          this.exchangeRates = response.data ?? []

          this.pagination.exchangeRates =
            response.meta ?? null

          return response
        } catch (error) {
          this.exchangeRates = []
          this.pagination.exchangeRates = null

          this.errors.exchangeRates =
            error.message || 'Unable to load exchange rates.'

          throw error
        } finally {
          this.loading.exchangeRates = false
        }
      },

      async createExchangeRate(data) {
        this.saving = true

        try {
          return await internationalExchangeRateApi.create(
            data
          )
        } finally {
          this.saving = false
        }
      },

      /*
      |--------------------------------------------------------------------------
      | International Settings
      |--------------------------------------------------------------------------
      */

      async loadSettings() {
        this.loading.settings = true
        this.errors.settings = null

        try {
          const response =
            await internationalSettingsApi.index()

          this.settings = response.data

          this.settingsMeta = response.meta

          return response
        } catch (error) {
          this.settings = null
          this.settingsMeta = null

          this.errors.settings =
            error.message || 'Unable to load settings.'

          throw error
        } finally {
          this.loading.settings = false
        }
      },

      async updateSettings(data) {
        this.saving = true

        try {
          return await internationalSettingsApi.update(
            data
          )
        } finally {
          this.saving = false
        }
      },

      /*
      |--------------------------------------------------------------------------
      | International Audit History
      |--------------------------------------------------------------------------
      */

      async loadAuditLogs(params = {}) {
        this.loading.auditLogs = true
        this.errors.auditLogs = null

        try {
          const response =
            await internationalAuditApi.index(params)

          this.auditLogs = response.data ?? []

          this.pagination.auditLogs =
            response.meta ?? null

          return response
        } catch (error) {
          this.auditLogs = []
          this.pagination.auditLogs = null

          this.errors.auditLogs =
            error.message || 'Unable to load audit history.'

          throw error
        } finally {
          this.loading.auditLogs = false
        }
      },

      /*
      |--------------------------------------------------------------------------
      | Reset International State
      |--------------------------------------------------------------------------
      */

      clearState() {
        this.$reset()
      },
    },
  }
)