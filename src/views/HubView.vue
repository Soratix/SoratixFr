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
/* Les créations remplissent exactement l'écran. La place de la barre du bas (fixe) est réservée
   à l'intérieur de la section (box-sizing: border-box), et non sous elle : sinon la page
   défilait de 4rem de trop une fois arrivée aux créations. */
.hub-content :deep(#creations) {
  box-sizing: border-box;
  min-height: 100vh;
  min-height: 100dvh;
  padding-bottom: 4rem !important; /* l'emporte sur py-4 de Bootstrap */
}
</style>
