import { defineConfig, mergeConfig } from 'vitest/config'
import viteConfig from './vite.config.js'

export default mergeConfig(
  viteConfig,
  defineConfig({
    test: {
      environment: 'jsdom',

      include: [
        'tests/unit/**/*.test.js',
      ],

      clearMocks: true,

      restoreMocks: true,

      testTimeout: 10000,

      hookTimeout: 10000,

      reporters: ['verbose'],
    },
  })
)
