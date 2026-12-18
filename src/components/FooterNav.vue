<template>
  <footer class="footer-nav border-top border-secondary py-2 px-3 d-flex justify-content-around">
    <button
      v-for="(label, key) in sections"
      :key="key"
      type="button"
      class="nav-button btn btn-link text-decoration-none fw-bold"
      :class="{ 'is-active': current === key }"
      :aria-current="current === key ? 'true' : undefined"
      @click="emit('change', key)"
    >
      {{ label }}
    </button>
  </footer>
</template>

<script setup lang="ts">
defineProps<{ current: string }>()
const emit = defineEmits<{ change: [id: string] }>()

const sections = {
  accueil: 'Accueil',
  creations: 'Créations',
} as const
</script>

<style scoped>
.footer-nav {
  z-index: 100;
  backdrop-filter: blur(6px);
  padding-bottom: 10px;
}

.nav-button {
  position: relative;
  color: #b8b3c9;
  transition: color 0.2s ease;
}

.nav-button::after {
  content: '';
  position: absolute;
  left: 25%;
  right: 25%;
  bottom: 2px;
  height: 2px;
  border-radius: 1px;
  background: linear-gradient(to right, #ebd6f8, #6a0dad);
  transform: scaleX(0);
  transition: transform 0.25s ease;
}

.nav-button:hover,
.nav-button:focus-visible,
.nav-button.is-active {
  color: #ffffff;
}

.nav-button.is-active::after {
  transform: scaleX(1);
}

@media (prefers-reduced-motion: reduce) {
  .nav-button,
  .nav-button::after {
    transition: none;
  }
}
</style>
