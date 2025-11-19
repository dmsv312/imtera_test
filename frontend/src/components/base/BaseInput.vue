<template>
  <label class="base-input">
    <span v-if="label" class="base-input__label">{{ label }}</span>
    <div class="base-input__wrapper" :class="{ 'has-error': error }">
      <input
        v-bind="$attrs"
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        :placeholder="placeholder"
      />
    </div>
    <span v-if="hint && !error" class="base-input__hint">{{ hint }}</span>
    <span v-if="error" class="base-input__error">{{ error }}</span>
  </label>
</template>

<script setup>
import { toRefs } from 'vue';

const props = defineProps({
  modelValue: {
    type: [String, Number],
    default: ''
  },
  label: {
    type: String,
    default: ''
  },
  placeholder: {
    type: String,
    default: ''
  },
  hint: {
    type: String,
    default: ''
  },
  error: {
    type: String,
    default: ''
  }
});

const { modelValue, label, placeholder, hint, error } = toRefs(props);
</script>

<style scoped>
.base-input {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 12px;
  color: #363740;
}

.base-input__label {
  font-weight: 600;
  color: #6c757d;
}

.base-input__wrapper {
  border: 1px solid #dce4ea;
  border-radius: 6px;
  background: #fff;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.base-input__wrapper:focus-within {
  border-color: #339af0;
  box-shadow: 0 0 0 2px rgba(51, 154, 240, 0.1);
}

.base-input__wrapper.has-error {
  border-color: #e03131;
}

input {
  border: none;
  outline: none;
  width: 100%;
  padding: 0.55rem 0.85rem;
  font-size: 14px;
  font-family: 'Mulish', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  color: #252733;
}

input::placeholder {
  color: #788397;
}

.base-input__hint {
  color: #6c757d;
}

.base-input__error {
  color: #e03131;
  font-weight: 600;
}
</style>
