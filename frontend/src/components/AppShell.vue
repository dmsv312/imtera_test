<template>
  <div class="app-shell">
    <app-sidebar />

    <div class="app-shell__main">
      <app-header
        :loading="loading"
        @logout="$emit('logout')"
      />

      <main class="app-shell__content">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import AppHeader from './AppHeader.vue';
import AppSidebar from './AppSidebar.vue';

defineProps({
  loading: {
    type: Boolean,
    default: false
  }
});

defineEmits(['logout']);
</script>

<style scoped>
.app-shell {
  min-height: 100vh;
  display: flex;
  background: #ffffff;
}

/* Правая колонка: хедер + контент */
.app-shell__main {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

/* Основной контент */
.app-shell__content {
  flex: 1;
  padding: 32px;
  /* фон оставляем общий, карточки уже белые */
}

/* Адаптив: сайдбар сверху, контент под ним */
@media (max-width: 900px) {
  .app-shell {
    flex-direction: column;
  }

  .app-shell__main {
    min-height: auto;
  }

  .app-shell__content {
    padding: 20px 16px 24px;
  }
}
</style>
