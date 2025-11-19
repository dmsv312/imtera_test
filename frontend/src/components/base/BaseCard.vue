<template>
  <section class="base-card" :class="{ 'base-card--interactive': clickable }" @click="$emit('click')">
    <header v-if="title || subtitle" class="base-card__header">
      <div>
        <p v-if="eyebrow" class="base-card__eyebrow">{{ eyebrow }}</p>
        <h3 v-if="title" class="base-card__title">{{ title }}</h3>
        <p v-if="subtitle" class="base-card__subtitle">{{ subtitle }}</p>
      </div>
      <slot name="header-actions"></slot>
    </header>
    <div class="base-card__body">
      <slot />
    </div>
  </section>
</template>

<script setup>
import { toRefs } from 'vue';

const props = defineProps({
  title: {
    type: String,
    default: ''
  },
  subtitle: {
    type: String,
    default: ''
  },
  eyebrow: {
    type: String,
    default: ''
  },
  clickable: {
    type: Boolean,
    default: false
  }
});

const { title, subtitle, eyebrow, clickable } = toRefs(props);
</script>

<style scoped>
.base-card {
  background: #ffffff;
  border: 1px solid #e0e7ec;
  border-radius: 12px;
  box-shadow: 0 2px 1px rgba(0, 0, 0, 0.02);
  padding: 20px 24px;
}

.base-card--interactive {
  cursor: pointer;
  transition: box-shadow 0.2s ease, transform 0.2s ease;
}

.base-card--interactive:hover {
  box-shadow: 0 12px 24px rgba(37, 39, 51, 0.08);
  transform: translateY(-2px);
}

.base-card__header {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 1.25rem;
}

.base-card__eyebrow {
  font-size: 12px;
  color: #6c757d;
  margin: 0 0 4px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.base-card__title {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #252733;
}

.base-card__subtitle {
  margin: 6px 0 0;
  font-size: 13px;
  color: #6c757d;
}

.base-card__body {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}
</style>
