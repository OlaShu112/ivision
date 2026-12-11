<script setup>
const questions = [
  {
    question: 'What is a domain name?',
    answer: 'A domain name is the unique address people use to find a website online.',
  },
  {
    question: 'Can I purchase a domain without a business subscription?',
    answer: 'Independent domain purchasing is planned for both customers and businesses.',
  },
  {
    question: 'Can I purchase a template before buying a domain?',
    answer: 'Yes. Our planned purchasing model allows domains and templates to be purchased independently.',
  },
  {
    question: 'Can I connect an existing domain?',
    answer: 'Domain connection will require ownership verification and appropriate DNS configuration.',
  },
  {
    question: 'How much does a domain cost?',
    answer: 'Registration and renewal prices depend on the extension, registrar and applicable fees.',
  },
  {
    question: 'Do I need a separate hosting package?',
    answer: 'Standalone hosting packages are not part of the current IVISION offering. Website publication will require an eligible subscription.',
  },
  {
    question: 'Can I manage multiple domains?',
    answer: 'Multiple domain ownership and management are planned for IVISION customer accounts.',
  },
  {
    question: 'What happens when my domain expires?',
    answer: 'Renewal and recovery conditions depend on the registry and domain extension.',
  },
]
</script>

<template>
  <section class="domain-section">
    <div class="domain-container domain-faq-container">
      <div class="domain-heading">
        <span class="domain-eyebrow">HELP AND INFORMATION</span>
        <h2>Frequently asked questions</h2>
      </div>

      <details
        v-for="item in questions"
        :key="item.question"
        class="domain-faq"
      >
        <summary>{{ item.question }}</summary>
        <p>{{ item.answer }}</p>
      </details>
    </div>
  </section>
</template>
