<template>
  <div class="auth-page">
    <base-card class="auth-card" title="Вход в панель управления" subtitle="Используйте корпоративную почту, чтобы продолжить.">
      <form class="auth-form" @submit.prevent="handleSubmit">
        <base-input
          label="E-mail"
          type="email"
          v-model="form.email"
          placeholder="admin@example.com"
          :error="fieldErrors.email"
          required
        />
        <base-input
          label="Пароль"
          type="password"
          v-model="form.password"
          placeholder="Введите пароль"
          :error="fieldErrors.password"
          required
        />
        <div v-if="error" class="auth-form__alert">{{ error }}</div>
        <base-button type="submit" :loading="loading" block>
          {{ loading ? 'Входим…' : 'Войти' }}
        </base-button>
      </form>
    </base-card>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import BaseButton from '../components/base/BaseButton.vue';
import BaseCard from '../components/base/BaseCard.vue';
import BaseInput from '../components/base/BaseInput.vue';
import api from '../api/http';

const emit = defineEmits(['login-success']);

const form = reactive({
  email: 'admin@example.com',
  password: 'password'
});
const loading = ref(false);
const error = ref('');
const fieldErrors = reactive({
  email: '',
  password: ''
});

async function handleSubmit() {
  loading.value = true;
  error.value = '';
  fieldErrors.email = '';
  fieldErrors.password = '';
  try {
    const { data } = await api.post('/login', form);
    localStorage.setItem('auth_token', data.token);
    emit('login-success');
  } catch (err) {
    if (err.response?.status === 422 && err.response?.data?.errors) {
      fieldErrors.email = err.response.data.errors.email?.[0] || '';
      fieldErrors.password = err.response.data.errors.password?.[0] || '';
      error.value = err.response.data.message || 'Проверьте введённые данные.';
    } else {
      error.value = err.response?.data?.message || 'Не удалось войти. Попробуйте снова.';
    }
  } finally {
    loading.value = false;
  }
}
</script>

<style scoped>
.auth-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px 16px;
  background: #f6f8fa;
}

.auth-card {
  width: 100%;
  max-width: 420px;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.auth-form__alert {
  padding: 10px 12px;
  background: rgba(224, 49, 49, 0.08);
  border: 1px solid rgba(224, 49, 49, 0.2);
  border-radius: 8px;
  color: #e03131;
  font-size: 13px;
}
</style>
