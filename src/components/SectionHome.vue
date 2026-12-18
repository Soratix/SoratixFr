<template>
  <section id="accueil" ref="hostRef" class="hero-section hub-section">
    <canvas ref="canvasRef" class="hero-particles" aria-hidden="true"></canvas>

    <div class="container content">
      <h1 class="display-3 fw-bold text-gradient mb-5">Soratix.fr</h1>
      <p class="lead hero-subtitle">
        Bienvenue sur mon hub créatif — outils, projets et expérimentations
      </p>
      <button type="button" class="custom-button live hero-cta mt-4" @click="emit('explore')">
        Voir mes créations
      </button>
    </div>

    <button
      type="button"
      class="hero-arrow"
      aria-label="Descendre vers les créations"
      @click="emit('explore')"
    >
      <svg viewBox="0 0 24 24" width="28" height="28" aria-hidden="true">
        <path
          d="M6 9l6 6 6-6"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
        />
      </svg>
    </button>
  </section>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useParticles } from '@/composables/useParticles'

const emit = defineEmits<{ explore: [] }>()

const hostRef = ref<HTMLElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)

useParticles(canvasRef, hostRef)
</script>

<style scoped>
.hero-particles {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
}

.hero-subtitle {
  color: #b8b3c9;
}

.hero-cta {
  opacity: 1;
  border-color: rgba(0, 255, 195, 0.3);
}

/* Plus spécifique que .custom-button:hover (main.css, chargé après en production). */
.hero-section .hero-cta:hover {
  transform: none;
  filter: none;
  border-color: #00ffc3;
  box-shadow: 0 0 8px rgba(0, 255, 195, 0.4);
}

.hero-arrow {
  position: absolute;
  bottom: 5rem; /* au-dessus de la barre du bas fixe */
  left: 50%;
  z-index: 4;
  translate: -50% 0;
  padding: 0.5rem;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: #ebd6f8;
  opacity: 0.7;
  cursor: pointer;
  transition: opacity 0.2s ease;
  animation: hero-arrow-pulse 2s ease-in-out infinite;
}

.hero-arrow:hover,
.hero-arrow:focus-visible {
  opacity: 1;
}

@keyframes hero-arrow-pulse {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(6px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .hero-arrow {
    animation: none;
  }
}
</style>
