<template>
  <div class="hub-layout text-light">
    <main class="hub-stage">
      <div class="hub-track" :style="{ transform: `translateY(${-pageIndex * 100}%)` }">
        <div
          v-for="id in PAGES"
          :key="id"
          class="hub-page"
          :class="{ 'is-active': active === id }"
          :inert="active !== id"
        >
          <SectionHome v-if="id === 'accueil'" @explore="go('creations')" />
          <SectionCreations v-else />
        </div>
      </div>
    </main>

    <FooterNav :current="active" @change="go" />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import SectionHome from '@/components/SectionHome.vue'
import SectionCreations from '@/components/SectionCreations.vue'
import FooterNav from '@/components/FooterNav.vue'
import { usePageNav } from '@/composables/usePageNav'

const PAGES = ['accueil', 'creations'] as const

const { active, go } = usePageNav(PAGES)
const pageIndex = computed(() => Math.max(0, PAGES.indexOf(active.value as (typeof PAGES)[number])))
</script>

<style scoped>
/* Pas de défilement : la scène occupe l'écran et les pages glissent l'une sur l'autre. */
.hub-stage {
  position: fixed;
  inset: 0;
  overflow: hidden;
}

.hub-track {
  height: 100%;
  transition: transform 0.9s cubic-bezier(0.77, 0, 0.18, 1);
}

.hub-page {
  height: 100%;
  overflow: hidden;
  opacity: 0.25;
  transform: scale(0.94);
  transition:
    opacity 0.9s ease,
    transform 0.9s cubic-bezier(0.77, 0, 0.18, 1);
}

.hub-page.is-active {
  opacity: 1;
  transform: none;
}

/* La place de la barre du bas (fixe) est réservée à l'intérieur de la page des créations. */
.hub-page :deep(#creations) {
  box-sizing: border-box;
  height: 100%;
  padding-bottom: 4rem !important; /* l'emporte sur py-4 de Bootstrap */
  overflow-y: auto; /* seulement sur les écrans trop bas pour tout afficher */
}

.hub-page :deep(.hero-section) {
  height: 100%;
  min-height: 0;
}

@media (prefers-reduced-motion: reduce) {
  .hub-track,
  .hub-page {
    transition: none;
  }
}
</style>
