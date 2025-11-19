<template>
  <header class="app-topbar">
    <div class="app-topbar__spacer"></div>

    <button
      type="button"
      class="app-topbar__logout"
      @click="$emit('logout')"
      :disabled="loading"
      aria-label="Выйти"
    >
      <svg
        width="44"
        height="44"
        viewBox="0 0 44 44"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        class="app-topbar__logout-icon"
      >
        <rect width="44" height="44" fill="#f5f7fb" />
        <path
          d="M15.2 29.7778H24V32H15.2C13.99 32 13 31 13 29.7778V14.2222C13 13 13.99 12 15.2 12H24V14.2222H15.2V29.7778Z"
          fill="#909AB4"
        />
        <path
          d="M26.1 17L25.113 18.0071L28.319 21.2857H21V22.7143H28.319L25.106 25.9929L26.1 27L31 22L26.1 17Z"
          fill="#909AB4"
          stroke="#909AB4"
        />
      </svg>
    </button>
  </header>
</template>

<script setup>
defineProps({
  loading: {
    type: Boolean,
    default: false
  }
});

defineEmits(['logout']);
</script>

<style scoped>
.app-topbar {
  height: 64px;
  background: #f5f7fb;
  border-bottom: 1px solid #dce4ea;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 32px;
}

.app-topbar__spacer {
  flex: 1;
}

/* Кнопка-иконка выхода */
.app-topbar__logout {
  width: 44px;
  height: 44px;
  padding: 0;
  border-radius: 12px;
  border: 0px solid #e1e4ee;
  background: #f5f7fb;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: box-shadow 0.15s ease, transform 0.1s ease, background 0.15s ease;
}

.app-topbar__logout-icon {
  display: block;
}

.app-topbar__logout:hover:not(:disabled) {
  box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
  transform: translateY(-1px);
}

.app-topbar__logout:active:not(:disabled) {
  transform: translateY(0);
  box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
}

.app-topbar__logout:disabled {
  opacity: 0.6;
  cursor: default;
}

/* Адаптив – чуть меньше паддинги */
@media (max-width: 900px) {
  .app-topbar {
    padding: 0 16px;
  }
}
</style>
