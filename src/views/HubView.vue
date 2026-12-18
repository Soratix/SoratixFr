<template>
  <div class="hub-layout text-light">
    <main class="hub-content">
      <SectionHome @explore="scrollTo('creations')" />
      <SectionCreations />
    </main>

    <FooterNav :current="active" @change="scrollTo" />
  </div>
</template>

<script setup lang="ts">
import SectionHome from '@/components/SectionHome.vue'
import SectionCreations from '@/components/SectionCreations.vue'
import FooterNav from '@/components/FooterNav.vue'
import { useActiveSection } from '@/composables/useActiveSection'

const { active, scrollTo } = useActiveSection(['accueil', 'creations'])
</script>

<style scoped>
/* La barre du bas est fixe : on réserve sa hauteur pour qu'elle ne masque jamais le contenu. */
.hub-content {
  padding-bottom: 4rem;
}

.hub-content :deep(#creations) {
  min-height: 100vh;
  min-height: 100dvh;
  scroll-margin-top: 0;
}
</style>
