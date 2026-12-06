/*
|--------------------------------------------------------------------------
| IVISION — Application Entry Point
|--------------------------------------------------------------------------
| Vue 3
| Pinia State Management
| Vue Router
| Authentication Initialisation
| Global Typography
| Global Application Styles
| Application Startup Diagnostics
|--------------------------------------------------------------------------
*/

import { createApp } from 'vue'
import { createPinia } from 'pinia'

/*
|--------------------------------------------------------------------------
| Global Font Families
|--------------------------------------------------------------------------
*/

import '@fontsource-variable/geist'
import '@fontsource-variable/geist-mono'
import '@fontsource-variable/inter'
import '@fontsource-variable/roboto'

/*
|--------------------------------------------------------------------------
| Global Stylesheets
|--------------------------------------------------------------------------
*/

import './styles/main.css'
import './styles/typography.css'

/*
|--------------------------------------------------------------------------
| Application Components
|--------------------------------------------------------------------------
*/

import App from './App.vue'
import router from './router'

/*
|--------------------------------------------------------------------------
| Application Stores
|--------------------------------------------------------------------------
*/

import { useAuthStore } from './stores/auth'

/*
|--------------------------------------------------------------------------
| Initialise IVISION Application
|--------------------------------------------------------------------------
*/

async function bootstrap() {

  console.log('[IVISION] Starting application')

  const app = createApp(App)

  console.log('[IVISION] Vue application created')

  /*
  |--------------------------------------------------------------------------
  | Initialise Pinia
  |--------------------------------------------------------------------------
  */

  const pinia = createPinia()

  app.use(pinia)

  console.log('[IVISION] Pinia initialised')

  /*
  |--------------------------------------------------------------------------
  | Restore Authentication Session
  |--------------------------------------------------------------------------
  */

  const auth = useAuthStore(pinia)

  try {

    console.log(
      '[IVISION] Initialising authentication'
    )

    await auth.init()

    console.log(
      '[IVISION] Authentication initialised'
    )

  } catch (error) {

    console.error(
      '[IVISION] Authentication initialisation failed:',
      error
    )

  }

  /*
  |--------------------------------------------------------------------------
  | Register Vue Router
  |--------------------------------------------------------------------------
  */

  console.log('[IVISION] Registering router')

  app.use(router)

  console.log('[IVISION] Router registered')

  /*
  |--------------------------------------------------------------------------
  | Wait for Router Initialisation
  |--------------------------------------------------------------------------
  */

  console.log('[IVISION] Waiting for router')

  await router.isReady()

  console.log('[IVISION] Router ready')

  /*
  |--------------------------------------------------------------------------
  | Mount IVISION Application
  |--------------------------------------------------------------------------
  */

  console.log('[IVISION] Mounting application')

  app.mount('#app')

  console.log('[IVISION] Application mounted')

}

/*
|--------------------------------------------------------------------------
| Start Application
|--------------------------------------------------------------------------
*/

bootstrap().catch(error => {

  console.error(
    '[IVISION] Application initialisation failed:',
    error
  )

})