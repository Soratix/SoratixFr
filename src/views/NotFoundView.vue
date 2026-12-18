<template>
  <div
    class="not-found-page min-vh-100 text-light d-flex align-items-center justify-content-center p-4"
  >
    <div class="not-found-card text-center">
      <p class="not-found-code text-gradient fw-bold mb-2">404</p>
      <h1 class="h4 mb-3">Page introuvable</h1>
      <p class="text-secondary mb-4">
        L'adresse <code>{{ route.fullPath }}</code> ne correspond à aucune page de Soratix.fr.
      </p>
      <router-link to="/" class="custom-button">← Retour à l'accueil</router-link>
    </div>
  </div>
</template>

<script setup lang="ts">
import { useRoute } from 'vue-router'
import { useNoIndex } from '@/composables/useNoIndex'

const route = useRoute()

// Le serveur renvoie l'application (code 200) pour toute adresse : c'est cette page qui signale
// l'absence de contenu, et elle ne doit pas être indexée.
useNoIndex('Page introuvable · Soratix.fr')
</script>

<style scoped>
.not-found-card {
  max-width: 460px;
  width: 100%;
  background-color: rgba(10, 8, 21, 0.85);
  border: 1px solid rgba(106, 13, 173, 0.35);
  border-radius: 0.75rem;
  padding: 2rem 1.5rem;
  box-shadow: 0 0 12px rgba(106, 13, 173, 0.25);
}

.not-found-code {
  font-size: 4rem;
  line-height: 1;
}

code {
  color: #ebd6f8;
  word-break: break-all;
}
</style>
