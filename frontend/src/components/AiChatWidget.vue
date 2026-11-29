<script setup>
import {
  computed,
  nextTick,
  ref,
  watch,
} from 'vue'

import { useRoute } from 'vue-router'
import { api } from '@/api/http'

const route = useRoute()

const isOpen = ref(false)
const message = ref('')
const loading = ref(false)
const chatBody = ref(null)

let conversationVersion = 0

const storeSlug = computed(() => {
  return typeof route.params.store === 'string'
    ? route.params.store
    : null
})

const welcome = computed(() => {
  if (storeSlug.value) {
    return "Welcome! I'm your intelligent business assistant, powered by IVISION AI. How can I help you today?"
  }

  return "Welcome to IVISION AI! How can I help you today?"
})

const messages = ref([
  {
    role: 'assistant',
    content: welcome.value,
  },
])

watch(storeSlug, () => {
  conversationVersion++

  message.value = ''
  loading.value = false

  messages.value = [
    {
      role: 'assistant',
      content: welcome.value,
    },
  ]
})

const canSend = computed(() => {
  return (
    message.value.trim().length > 0 &&
    !loading.value
  )
})

async function scrollToBottom() {
  await nextTick()

  if (chatBody.value) {
    chatBody.value.scrollTop =
      chatBody.value.scrollHeight
  }
}

function toggleChat() {
  isOpen.value = !isOpen.value

  if (isOpen.value) {
    scrollToBottom()
  }
}

async function sendMessage() {
  const question = message.value.trim()

  if (!question || loading.value) {
    return
  }

  const version = conversationVersion
  const selectedStore = storeSlug.value

  const history = messages.value
    .slice(1)
    .slice(-10)
    .map(({ role, content }) => ({
      role,
      content: content.slice(0, 2000),
    }))

  messages.value.push({
    role: 'user',
    content: question,
  })

  message.value = ''
  loading.value = true

  await scrollToBottom()

  try {
    const response = await api('/ai/chat', {
      method: 'POST',

      body: {
        message: question,
        store: selectedStore,
        history,
      },
    })

    if (version !== conversationVersion) {
      return
    }

    messages.value.push({
      role: 'assistant',

      content:
        response.reply ||
        'I could not generate a response.',
    })

  } catch {
    if (version !== conversationVersion) {
      return
    }

    messages.value.push({
      role: 'assistant',

      content:
        'IVISION AI is temporarily unavailable. Please try again.',
    })

  } finally {
    if (version === conversationVersion) {
      loading.value = false

      await scrollToBottom()
    }
  }
}
</script>

<template>
  <div class="ivision-chat">

    <section
      v-if="isOpen"
      class="chat-panel"
      role="dialog"
      aria-label="IVISION AI Assistant"
    >

      <header class="chat-header">
        <div>
          <strong>✦ IVISION AI</strong>

          <small>
            Intelligent Digital Technology
          </small>
        </div>

        <button
          type="button"
          aria-label="Close chat"
          @click="toggleChat"
        >
          ×
        </button>
      </header>

      <div
        ref="chatBody"
        class="chat-messages"
        role="log"
        aria-label="Chat conversation"
        aria-live="polite"
      >

        <div
          v-for="(item, index) in messages"
          :key="index"
          class="chat-bubble"
          :class="item.role"
        >
          {{ item.content }}
        </div>

        <div
          v-if="loading"
          class="chat-bubble assistant"
        >
          Thinking...
        </div>

      </div>

      <form
        class="chat-form"
        @submit.prevent="sendMessage"
      >

        <input
          v-model="message"
          type="text"
          placeholder="Ask IVISION AI..."
          aria-label="Enter your question"
          maxlength="1000"
          :disabled="loading"
        />

        <button
          type="submit"
          aria-label="Send message"
          :disabled="!canSend"
        >
          ➤
        </button>

      </form>

      <footer>
        Powered by IVISION AI
      </footer>

    </section>

    <button
      class="chat-launcher"
      type="button"
      :aria-label="
        isOpen
          ? 'Close AI chat'
          : 'Open AI chat'
      "
      :aria-expanded="isOpen"
      @click="toggleChat"
    >
      {{ isOpen ? '×' : '✦' }}
    </button>

  </div>
</template>

<style scoped>
.ivision-chat {
  position: fixed;
  right: 24px;
  bottom: 24px;
  z-index: 9999;
  font-family: var(
    --ivision-font-sans,
    system-ui
  );
}

.chat-launcher {
  width: 60px;
  height: 60px;
  border: 0;
  border-radius: 50%;
  background: #111827;
  color: #ffffff;
  font-size: 28px;
  cursor: pointer;
  box-shadow: 0 6px 24px #0003;
}

.chat-panel {
  display: flex;
  flex-direction: column;
  width: min(390px, calc(100vw - 32px));
  height: min(560px, calc(100dvh - 110px));
  margin-bottom: 14px;
  overflow: hidden;
  border: 1px solid #e5e7eb;
  border-radius: 18px;
  background: #ffffff;
  box-shadow: 0 12px 48px #0003;
}

.chat-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 18px;
  background: #111827;
  color: #ffffff;
}

.chat-header strong,
.chat-header small {
  display: block;
}

.chat-header strong {
  font-size: 17px;
  font-weight: 650;
}

.chat-header small {
  margin-top: 6px;
  color: #d1d5db;
  font-size: 11px;
}

.chat-header button {
  border: 0;
  background: transparent;
  color: #ffffff;
  font-size: 28px;
  cursor: pointer;
}

.chat-messages {
  flex: 1;
  overflow-y: auto;
  padding: 16px;
  background: #f8fafc;
}

.chat-bubble {
  max-width: 86%;
  margin-bottom: 12px;
  padding: 12px;
  border-radius: 14px;
  font-size: 13px;
  line-height: 1.6;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.chat-bubble.assistant {
  margin-right: auto;
  background: #ffffff;
  color: #111827;
  border: 1px solid #e5e7eb;
}

.chat-bubble.user {
  margin-left: auto;
  background: #111827;
  color: #ffffff;
}

.chat-form {
  display: flex;
  gap: 8px;
  padding: 12px;
  border-top: 1px solid #e5e7eb;
}

.chat-form input {
  flex: 1;
  min-width: 0;
  padding: 12px;
  border: 1px solid #d1d5db;
  border-radius: 9px;
  font: inherit;
  font-size: 13px;
  color: #111827;
  background: #ffffff;
}

.chat-form button {
  width: 42px;
  border: 0;
  border-radius: 9px;
  background: #111827;
  color: #ffffff;
  cursor: pointer;
}

.chat-form button:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.chat-panel footer {
  padding: 0 12px 10px;
  color: #6b7280;
  font-size: 10px;
  text-align: center;
}

button:focus-visible,
input:focus-visible {
  outline: 2px solid #64748b;
  outline-offset: 3px;
}

@media (max-width: 480px) {
  .ivision-chat {
    right: 16px;
    bottom: 16px;
  }
}
</style>