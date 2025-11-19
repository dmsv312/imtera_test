<template>
  <div class="settings">
    <div class="settings__heading">
      <h2>Подключить Яндекс</h2>
      <p class="settings__subtitle">
        Укажите ссылку на Яндекс, пример
        <a
          href="https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/"
          target="_blank"
          rel="noopener noreferrer"
        >
          https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/
        </a>
      </p>
    </div>

    <template v-if="isFetching">
      <div class="settings__skeleton"></div>
    </template>
    <template v-else>
      <form class="settings__form" @submit.prevent="save">
        <base-input
          v-model="form.yandex_url"
          type="url"
          placeholder="https://yandex.ru/maps/org/samoye_populyarnoye_kafe/1010501395/reviews/"
          :error="fieldErrors.yandex_url"
          required
        />

        <div class="settings__actions">
          <base-button type="submit" :loading="isSaving">
            {{ isSaving ? 'Сохраняем…' : 'Сохранить' }}
          </base-button>

          <span v-if="message" class="settings__message">{{ message }}</span>
          <span v-if="error" class="settings__error">{{ error }}</span>
        </div>
      </form>
    </template>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseInput from '../components/base/BaseInput.vue';
import api from '../api/http';

const form = reactive({
  yandex_url: ''
});

const isFetching = ref(true);
const isSaving = ref(false);
const message = ref('');
const error = ref('');
const fieldErrors = reactive({
  yandex_url: ''
});

onMounted(loadSettings);

function resetState() {
  message.value = '';
  error.value = '';
  fieldErrors.yandex_url = '';
}

async function loadSettings() {
  isFetching.value = true;
  resetState();

  try {
    const { data } = await api.get('/settings');
    form.yandex_url = data.yandex_url || '';
  } catch (err) {
    error.value = 'Не удалось загрузить сохранённые настройки.';
  } finally {
    isFetching.value = false;
  }
}

async function save() {
  isSaving.value = true;
  resetState();

  try {
    const { data } = await api.post('/settings', form);
    form.yandex_url = data.yandex_url;
    message.value = 'Настройки сохранены';
  } catch (err) {
    if (err.response?.status === 422) {
      fieldErrors.yandex_url =
        err.response?.data?.errors?.yandex_url?.[0] ||
        err.response?.data?.message ||
        'Проверьте ссылку.';
    } else {
      error.value = err.response?.data?.message || 'Не удалось сохранить настройки.';
    }
  } finally {
    isSaving.value = false;
  }
}
</script>

<style scoped>
.settings {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.settings__heading {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

h2 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #252733;
}

.settings__subtitle {
  margin: 0;
  font-size: 12px;
  color: #6c757d;
}

.settings__subtitle a {
  text-decoration: none;
  color: #3b7ddd;
}

.settings__subtitle a:hover {
  text-decoration: underline;
}

.settings__form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.settings__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
}

.settings__message {
  color: #2f9e44;
  font-size: 13px;
  font-weight: 600;
}

.settings__error {
  color: #e03131;
  font-size: 13px;
  font-weight: 600;
}

.settings__skeleton {
  height: 100px;
  border-radius: 12px;
  background: linear-gradient(90deg, #f6f8fa 0%, #e9eef3 50%, #f6f8fa 100%);
  background-size: 200% 100%;
  animation: pulse 1.5s ease infinite;
}

@keyframes pulse {
  0% {
    background-position: 200% 0;
  }
  100% {
    background-position: -200% 0;
  }
}

@media (max-width: 768px) {
  .settings {
    gap: 16px;
  }
}
</style>
