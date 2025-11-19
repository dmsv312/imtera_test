<template>
  <button
    class="base-button"
    :class="[`base-button--${variant}`, { 'is-block': block, 'is-loading': loading }]"
    :disabled="disabled || loading"
    v-bind="$attrs"
  >
    <span v-if="loading" class="base-button__spinner" aria-hidden="true"></span>
    <span class="base-button__label"><slot /></span>
  </button>
</template>

<script setup>
import { toRefs } from 'vue';

const props = defineProps({
  variant: {
    type: String,
    default: 'primary'
  },
  block: {
    type: Boolean,
    default: false
  },
  loading: {
    type: Boolean,
    default: false
  },
  disabled: {
    type: Boolean,
    default: false
  }
});

const { variant, block, loading, disabled } = toRefs(props);
</script>

<style scoped>
.base-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  border-radius: 6px;
  border: 1px solid transparent;
  font-family: 'Mulish', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  font-weight: 600;
  font-size: 14px;
  line-height: 1;
  padding: 0.5rem 1.25rem;
  height: 36px;
  cursor: pointer;
  transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease, opacity 0.2s ease;
}

.base-button.is-block {
  width: 100%;
}

.base-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.base-button--primary {
  background: #339af0;
  color: #fff;
  border-color: #339af0;
}

.base-button--primary:not(:disabled):hover {
  background: #2781cc;
  border-color: #2781cc;
}

.base-button--secondary {
  background: #ffffff;
  color: #363740;
  border-color: #dce4ea;
}

.base-button--secondary:not(:disabled):hover {
  border-color: #b8c4ce;
}

.base-button--ghost {
  background: transparent;
  color: #339af0;
  border-color: transparent;
}

.base-button--ghost:not(:disabled):hover {
  background: rgba(51, 154, 240, 0.08);
}

.base-button__spinner {
  width: 16px;
  height: 16px;
  border-radius: 50%;
  border: 2px solid rgba(255, 255, 255, 0.6);
  border-top-color: #fff;
  animation: spin 0.8s linear infinite;
}

.base-button--secondary .base-button__spinner,
.base-button--ghost .base-button__spinner {
  border-color: rgba(51, 58, 64, 0.2);
  border-top-color: #363740;
}

.base-button__label {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
