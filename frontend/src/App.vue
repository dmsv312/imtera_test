<template>
  <div class="app">
    <app-shell v-if="showShell" :loading="shellLoading" @logout="handleLogout">
      <router-view />
    </app-shell>
    <router-view v-else @login-success="handleLoginSuccess" />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppShell from './components/AppShell.vue';
import api from './api/http';

const router = useRouter();
const route = useRoute();
const isAuthenticated = ref(false);
const shellLoading = ref(false);

function syncAuthState() {
  isAuthenticated.value = !!localStorage.getItem('auth_token');
}

const showShell = computed(() => route.meta.requiresAuth && isAuthenticated.value);

onMounted(() => {
  syncAuthState();
  window.addEventListener('storage', syncAuthState);
});

onBeforeUnmount(() => {
  window.removeEventListener('storage', syncAuthState);
});

async function handleLogout() {
  shellLoading.value = true;
  try {
    await api.post('/logout');
  } catch (error) {
    console.error('Logout failed', error);
  } finally {
    localStorage.removeItem('auth_token');
    isAuthenticated.value = false;
    shellLoading.value = false;
    router.push({ name: 'login' });
  }
}

function handleLoginSuccess() {
  isAuthenticated.value = true;
  router.push({ name: 'reviews' });
}
</script>

<style scoped>
.app {
  min-height: 100vh;
  background: #f6f8fa;
}
</style>
